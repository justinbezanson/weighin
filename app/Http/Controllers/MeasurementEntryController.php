<?php

namespace App\Http\Controllers;

use App\Actions\RecordWeight;
use App\Http\Requests\StoreMeasurementEntryRequest;
use App\MeasurementDimension;
use App\MeasurementSaveStatus;
use App\UnitPreference;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class MeasurementEntryController extends Controller
{
    /**
     * Create or update the user's Weight value for a measurement date.
     */
    public function store(
        StoreMeasurementEntryRequest $request,
        RecordWeight $recordWeight,
    ): RedirectResponse {
        $user = $request->user();

        $weightType = $user->measurementTypes()
            ->where('dimension', MeasurementDimension::Weight)
            ->where('is_builtin', true)
            ->firstOrFail();

        $validated = $request->validated();

        $status = $recordWeight->handle(
            $user,
            $weightType,
            $validated['measurement_date'],
            $validated['weight'] ?? null,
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
