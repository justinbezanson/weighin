<?php

namespace App\Actions;

use App\MeasurementSaveStatus;
use App\Models\MeasurementEntry;
use App\Models\MeasurementType;
use App\Models\User;
use App\UnitPreference;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordWeight
{
    /**
     * Create or update the user's Weight value for a measurement date.
     */
    public function handle(
        User $user,
        MeasurementType $weightType,
        string $measurementDate,
        ?string $weight,
        int $expectedVersion,
        UnitPreference $unitPreference,
    ): MeasurementSaveStatus {
        try {
            return DB::transaction(function () use (
                $user,
                $weightType,
                $measurementDate,
                $weight,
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

                if ($entry === null) {
                    if ($weight === null || $weight === '') {
                        throw ValidationException::withMessages([
                            'weight' => __('Enter a weight before saving measurements.'),
                        ]);
                    }

                    $entry = $user->measurementEntries()->create([
                        'measurement_date' => $measurementDate,
                        'timezone' => $user->timezone ?? config('app.timezone'),
                        'version' => 1,
                    ]);

                    $this->storeValue($entry, $weightType, $weight, $unitPreference);

                    return MeasurementSaveStatus::Created;
                }

                $existingValue = $entry->values()
                    ->where('measurement_type_id', $weightType->id)
                    ->first();

                if ($weight === null || $weight === '') {
                    return MeasurementSaveStatus::Unchanged;
                }

                if ($existingValue !== null && $this->matchesDisplayedWeight(
                    $weight,
                    $unitPreference->formatWeightFromKilograms($existingValue->value),
                )) {
                    return MeasurementSaveStatus::Unchanged;
                }

                if ($existingValue === null) {
                    $this->storeValue($entry, $weightType, $weight, $unitPreference);
                } else {
                    $existingValue->update([
                        'value' => $this->kilograms($weight, $unitPreference),
                    ]);
                }

                $entry->increment('version');

                return MeasurementSaveStatus::Updated;
            });
        } catch (UniqueConstraintViolationException) {
            return MeasurementSaveStatus::Conflict;
        }
    }

    /**
     * Store a new metric weight value on the entry.
     */
    private function storeValue(
        MeasurementEntry $entry,
        MeasurementType $weightType,
        string $weight,
        UnitPreference $unitPreference,
    ): void {
        $entry->values()->create([
            'measurement_type_id' => $weightType->id,
            'value' => $this->kilograms($weight, $unitPreference),
        ]);
    }

    /**
     * Convert the entered weight and enforce the safety limit in kilograms.
     */
    private function kilograms(string $weight, UnitPreference $unitPreference): string
    {
        $kilograms = $unitPreference->convertWeightToKilograms($weight);

        if ((float) $kilograms > (float) $unitPreference->maximumWeightKilograms()) {
            throw ValidationException::withMessages([
                'weight' => __('Weight must be :maximum :unit or less.', [
                    'maximum' => $unitPreference->maximumWeightInput(),
                    'unit' => $unitPreference->weightSymbol(),
                ]),
            ]);
        }

        return $kilograms;
    }

    /**
     * Determine whether the input still matches the rounded displayed value.
     */
    private function matchesDisplayedWeight(string $input, string $displayedWeight): bool
    {
        return (float) $input === (float) $displayedWeight;
    }
}
