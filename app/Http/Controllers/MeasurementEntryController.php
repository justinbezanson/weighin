<?php

namespace App\Http\Controllers;

use App\Actions\DeleteMeasurementEntry;
use App\Actions\DeleteMeasurementValue;
use App\Actions\RecordMeasurements;
use App\Http\Requests\DeleteMeasurementEntryRequest;
use App\Http\Requests\DeleteMeasurementValueRequest;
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
            ->whereKey($typeIds)
            ->get()
            ->keyBy('id');

        abort_if($types->count() !== $typeIds->count(), 404);

        $entry = $user->measurementEntries()
            ->whereDate('measurement_date', $validated['measurement_date'])
            ->with('values')
            ->first();

        foreach ($types as $type) {
            $hasExistingValue = $entry?->values->contains('measurement_type_id', $type->id) ?? false;

            abort_if($type->archived_at !== null && ! $hasExistingValue, 404);
        }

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

            return to_route('dashboard', ['date' => $validated['measurement_date']])->withErrors([
                'measurement' => __('These measurements changed in another tab or device. Review the current values and submit again.'),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => match ($status) {
                MeasurementSaveStatus::Created => __('Measurements saved.'),
                MeasurementSaveStatus::Updated => __('Measurements updated.'),
                MeasurementSaveStatus::Unchanged => __('No changes to save.'),
                default => __('Measurements saved.'),
            },
        ]);

        return to_route('dashboard', ['date' => $validated['measurement_date']]);
    }

    /**
     * Delete a single measurement value from the user's entry for a date.
     */
    public function destroyValue(
        DeleteMeasurementValueRequest $request,
        MeasurementType $type,
        DeleteMeasurementValue $deleteMeasurementValue,
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($type->user_id === $user->id, 404);

        $status = $deleteMeasurementValue->handle(
            $user,
            $request->validated('measurement_date'),
            $type,
            (int) $request->validated('version'),
        );

        if ($status === MeasurementSaveStatus::Conflict) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('This measurement changed in another tab or device.'),
            ]);

            return to_route('dashboard', ['date' => $request->validated('measurement_date')])->withErrors([
                'measurement' => __('This measurement changed in another tab or device. Review the current values and try again.'),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Measurement value deleted.'),
        ]);

        return to_route('dashboard', ['date' => $request->validated('measurement_date')]);
    }

    /**
     * Delete the user's whole measurement entry for a date.
     */
    public function destroy(
        DeleteMeasurementEntryRequest $request,
        DeleteMeasurementEntry $deleteMeasurementEntry,
    ): RedirectResponse {
        $user = $request->user();

        $status = $deleteMeasurementEntry->handle(
            $user,
            $request->validated('measurement_date'),
            (int) $request->validated('version'),
        );

        if ($status === MeasurementSaveStatus::Conflict) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('This measurement day changed in another tab or device.'),
            ]);

            return to_route('dashboard', ['date' => $request->validated('measurement_date')])->withErrors([
                'measurement' => __('This measurement day changed in another tab or device. Review the current values and try again.'),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Measurement day deleted.'),
        ]);

        return to_route('dashboard', ['date' => $request->validated('measurement_date')]);
    }
}
