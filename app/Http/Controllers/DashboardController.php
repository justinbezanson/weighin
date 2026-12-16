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

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$today],
        ], [
            'date.before_or_equal' => __('Measurement date cannot be in the future.'),
            'date.date_format' => __('Enter a valid measurement date.'),
        ]);

        $selectedDate = $validated['date'] ?? $today;

        $activeTypes = $user->measurementTypes()
            ->active()
            ->orderByDesc('is_builtin')
            ->orderBy('id')
            ->get();

        $entry = $user->measurementEntries()
            ->whereDate('measurement_date', $selectedDate)
            ->with('values.measurementType')
            ->first();

        $valuesByType = $entry === null
            ? collect()
            : $entry->values->keyBy('measurement_type_id');

        $archivedTypesWithValues = $entry === null
            ? collect()
            : $entry->values
                ->map(fn ($value) => $value->measurementType)
                ->filter(fn (?MeasurementType $type): bool => $type !== null && $type->archived_at !== null)
                ->unique('id')
                ->sortBy('id')
                ->values();

        $types = $activeTypes
            ->concat($archivedTypesWithValues)
            ->unique('id')
            ->values();

        $version = $entry === null ? 0 : $entry->version;

        return Inertia::render('Dashboard', [
            'today' => $today,
            'timezone' => $timezone,
            'selectedDate' => $selectedDate,
            'entry' => [
                'measurement_date' => $selectedDate,
                'version' => $version,
            ],
            'types' => $types->map(function (MeasurementType $type) use ($valuesByType, $unitPreference): array {
                $value = $valuesByType->get($type->id);

                return [
                    'id' => $type->id,
                    'name' => $type->name,
                    'dimension' => $type->dimension,
                    'is_builtin' => $type->is_builtin,
                    'is_archived' => $type->archived_at !== null,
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
