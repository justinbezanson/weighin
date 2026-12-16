<?php

namespace App\Actions;

use App\MeasurementSaveStatus;
use App\Models\MeasurementType;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteMeasurementValue
{
    /**
     * Delete a single measurement value from the user's entry for a date.
     */
    public function handle(
        User $user,
        string $measurementDate,
        MeasurementType $type,
        int $expectedVersion,
    ): MeasurementSaveStatus {
        return DB::transaction(function () use (
            $user,
            $measurementDate,
            $type,
            $expectedVersion,
        ): MeasurementSaveStatus {
            $entry = $user->measurementEntries()
                ->whereDate('measurement_date', $measurementDate)
                ->lockForUpdate()
                ->first();

            if ($entry === null) {
                return MeasurementSaveStatus::Conflict;
            }

            if ($expectedVersion !== $entry->version) {
                return MeasurementSaveStatus::Conflict;
            }

            $value = $entry->values()
                ->where('measurement_type_id', $type->id)
                ->lockForUpdate()
                ->first();

            if ($value === null) {
                return MeasurementSaveStatus::Conflict;
            }

            $value->delete();

            if (! $entry->values()->exists()) {
                $entry->delete();

                return MeasurementSaveStatus::Updated;
            }

            $entry->increment('version');

            return MeasurementSaveStatus::Updated;
        });
    }
}
