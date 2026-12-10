<?php

namespace App\Http\Controllers;

use App\Actions\RecordMeasurements;
use App\Http\Requests\StoreMeasurementEntryRequest;
use App\MeasurementSaveStatus;
use App\Models\MeasurementType;
use App\UnitPreference;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class MeasurementEntryController extends Controller
{
    /**
     * Create or update the user's measurement values for a measurement date.
     */
    public function store(
        StoreMeasurementEntryRequest $request,
        RecordMeasurements $recordMeasurements,
    ): RedirectResponse {
        $user = $request->user();
        $validated = $request->validated();

        $submittedValues = $validated['values'] ?? [];
        $typeIds = collect(array_keys($submittedValues))
            ->map(fn (int|string $typeId): int => (int) $typeId)
            ->unique()
            ->values();

        $types = $user->measurementTypes()
            ->active()
            ->whereKey($typeIds)
            ->get()
            ->keyBy('id');

        abort_if($types->count() !== $typeIds->count(), 404);

        $values = [];

        foreach ($submittedValues as $typeId => $value) {
            /** @var MeasurementType|null $type */
            $type = $types->get((int) $typeId);

            if ($type === null) {
                abort(404);
            }

            $values[$type->id] = [
                'type' => $type,
                'value' => $value,
            ];
        }

        $status = $recordMeasurements->handle(
            $user,
            $validated['measurement_date'],
            $values,
            (int) $validated['version'],
            $user->unit_preference ?? UnitPreference::Metric,
        );

        if ($status === MeasurementSaveStatus::Conflict) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('These measurements changed in another tab or device.'),
            ]);

            return to_route('dashboard')->withErrors([
                'measurement' => __('These measurements changed in another tab or device. Review the current values and submit again.'),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => match ($status) {
                MeasurementSaveStatus::Created => __('Measurements saved.'),
                MeasurementSaveStatus::Updated => __('Measurements updated.'),
                MeasurementSaveStatus::Unchanged => __('No changes to save.'),
            },
        ]);

        return to_route('dashboard');
    }
}
