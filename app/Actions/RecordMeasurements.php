<?php

namespace App\Actions;

use App\MeasurementSaveStatus;
use App\Models\MeasurementType;
use App\Models\MeasurementValue;
use App\Models\User;
use App\UnitPreference;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordMeasurements
{
    /**
     * Create or update a day's measurement values for the user.
     *
     * @param  array<int, array{type: MeasurementType, value: string|null}>  $values
     */
    public function handle(
        User $user,
        string $measurementDate,
        array $values,
        int $expectedVersion,
        UnitPreference $unitPreference,
    ): MeasurementSaveStatus {
        try {
            return DB::transaction(function () use (
                $user,
                $measurementDate,
                $values,
                $expectedVersion,
                $unitPreference,
            ): MeasurementSaveStatus {
                $entry = $user->measurementEntries()
                    ->whereDate('measurement_date', $measurementDate)
                    ->lockForUpdate()
                    ->first();

                $actualVersion = $entry === null ? 0 : $entry->version;

                if ($expectedVersion !== $actualVersion) {
                    return MeasurementSaveStatus::Conflict;
                }

                $existingValues = $entry === null
                    ? collect()
                    : $entry->values()->get()->keyBy('measurement_type_id');

                $changes = $this->changedValues($values, $existingValues, $unitPreference);

                if ($entry === null) {
                    if ($changes === []) {
                        throw ValidationException::withMessages([
                            'values' => __('Enter at least one measurement before saving.'),
                        ]);
                    }

                    $entry = $user->measurementEntries()->create([
                        'measurement_date' => $measurementDate,
                        'timezone' => $user->timezone ?? config('app.timezone'),
                        'version' => 1,
                    ]);

                    foreach ($changes as $typeId => $metric) {
                        $entry->values()->create([
                            'measurement_type_id' => $typeId,
                            'value' => $metric,
                        ]);
                    }

                    return MeasurementSaveStatus::Created;
                }

                if ($changes === []) {
                    return MeasurementSaveStatus::Unchanged;
                }

                foreach ($changes as $typeId => $metric) {
                    $existingValue = $existingValues->get($typeId);

                    if ($existingValue === null) {
                        $entry->values()->create([
                            'measurement_type_id' => $typeId,
                            'value' => $metric,
                        ]);
                    } else {
                        $existingValue->update(['value' => $metric]);
                    }
                }

                $entry->increment('version');

                return MeasurementSaveStatus::Updated;
            });
        } catch (UniqueConstraintViolationException) {
            return MeasurementSaveStatus::Conflict;
        }
    }

    /**
     * Convert and collect the values that differ from the stored display values.
     *
     * @param  array<int, array{type: MeasurementType, value: string|null}>  $values
     * @param  Collection<int, MeasurementValue>  $existingValues
     * @return array<int, string>
     */
    private function changedValues(
        array $values,
        $existingValues,
        UnitPreference $unitPreference,
    ): array {
        $changes = [];

        foreach ($values as $typeId => $input) {
            $value = $input['value'];

            if ($value === null || trim($value) === '') {
                continue;
            }

            $type = $input['type'];
            $existingValue = $existingValues->get($typeId);

            if ($existingValue !== null && (float) $value === (float) $unitPreference->fromMetric(
                $type->dimension,
                $existingValue->value,
            )) {
                continue;
            }

            $changes[$typeId] = $this->toMetric($type, $value, $unitPreference);
        }

        return $changes;
    }

    /**
     * Convert an input to stored metric units and enforce the safety limit.
     */
    private function toMetric(
        MeasurementType $type,
        string $value,
        UnitPreference $unitPreference,
    ): string {
        $metric = $unitPreference->toMetric($type->dimension, $value);

        if ((float) $metric > (float) $unitPreference->maximumMetric($type->dimension)) {
            throw ValidationException::withMessages([
                "values.{$type->id}" => __(':name must be :maximum :unit or less.', [
                    'name' => $type->name,
                    'maximum' => $unitPreference->maximumInput($type->dimension),
                    'unit' => $unitPreference->unitSymbol($type->dimension),
                ]),
            ]);
        }

        return $metric;
    }
}
