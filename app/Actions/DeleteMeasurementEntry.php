<?php

namespace App\Actions;

use App\MeasurementSaveStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteMeasurementEntry
{
    /**
     * Delete the user's whole measurement entry for a date.
     */
    public function handle(
        User $user,
        string $measurementDate,
        int $expectedVersion,
    ): MeasurementSaveStatus {
        return DB::transaction(function () use (
            $user,
            $measurementDate,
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

            $entry->delete();

            return MeasurementSaveStatus::Updated;
        });
    }
}
