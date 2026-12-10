<?php

namespace App\Http\Controllers;

use App\Models\MeasurementType;
use App\UnitPreference;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the daily entry form and the current day's recorded values.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $timezone = $user->timezone ?? config('app.timezone');
        $today = now($timezone)->toDateString();
        $unitPreference = $user->unit_preference ?? UnitPreference::Metric;

        $types = $user->measurementTypes()
            ->active()
            ->orderByDesc('is_builtin')
            ->orderBy('id')
            ->get();

        $entry = $user->measurementEntries()
            ->whereDate('measurement_date', $today)
            ->with('values')
            ->first();

        $valuesByType = $entry === null
            ? collect()
            : $entry->values->keyBy('measurement_type_id');

        $version = $entry === null ? 0 : $entry->version;

        return Inertia::render('Dashboard', [
            'today' => $today,
            'timezone' => $timezone,
            'entry' => [
                'measurement_date' => $today,
                'version' => $version,
            ],
            'types' => $types->map(function (MeasurementType $type) use ($valuesByType, $unitPreference): array {
                $value = $valuesByType->get($type->id);

                return [
                    'id' => $type->id,
                    'name' => $type->name,
                    'dimension' => $type->dimension,
                    'is_builtin' => $type->is_builtin,
                    'unit' => $unitPreference->unitSymbol($type->dimension),
                    'max' => $unitPreference->maximumInput($type->dimension),
                    'value' => $value === null
                        ? null
                        : $unitPreference->fromMetric($type->dimension, $value->value),
                ];
            })->values(),
        ]);
    }
}
