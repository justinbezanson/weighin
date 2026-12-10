<?php

namespace App\Http\Controllers;

use App\MeasurementDimension;
use App\UnitPreference;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the daily Weight entry form and the current day's recorded values.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $timezone = $user->timezone ?? config('app.timezone');
        $today = now($timezone)->toDateString();
        $unitPreference = $user->unit_preference ?? UnitPreference::Metric;

        $weightType = $user->measurementTypes()
            ->where('dimension', MeasurementDimension::Weight)
            ->where('is_builtin', true)
            ->first();

        $entry = $user->measurementEntries()
            ->whereDate('measurement_date', $today)
            ->with('values')
            ->first();

        $weightValue = $weightType === null
            ? null
            : $entry?->values->firstWhere('measurement_type_id', $weightType->id);

        $version = $entry === null ? 0 : $entry->version;

        return Inertia::render('Dashboard', [
            'today' => $today,
            'timezone' => $timezone,
            'entry' => [
                'measurement_date' => $today,
                'version' => $version,
                'weight' => $weightValue === null
                    ? null
                    : $unitPreference->formatWeightFromKilograms($weightValue->value),
            ],
            'weight' => [
                'available' => $weightType !== null,
                'unit' => $unitPreference->weightSymbol(),
                'max' => $unitPreference->maximumWeightInput(),
            ],
        ]);
    }
}
