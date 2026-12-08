<?php

namespace App\Actions;

use App\MeasurementDimension;
use App\MeasurementTemplate;
use App\Models\MeasurementType;
use App\Models\User;
use App\UnitPreference;
use Illuminate\Support\Facades\DB;

class CompleteSetup
{
    /**
     * Complete the user's setup without duplicating the measurement catalog.
     *
     * @param  array<int, MeasurementTemplate>  $templates
     */
    public function handle(
        User $user,
        UnitPreference $unitPreference,
        string $timezone,
        array $templates,
    ): void {
        DB::transaction(function () use ($user, $unitPreference, $timezone, $templates): void {
            $user->forceFill([
                'unit_preference' => $unitPreference,
                'timezone' => $timezone,
                'setup_completed_at' => $user->setup_completed_at ?? now(),
            ])->save();

            $user->measurementTypes()->firstOrCreate(
                ['normalized_name' => MeasurementType::normalizeName('Weight')],
                [
                    'name' => 'Weight',
                    'dimension' => MeasurementDimension::Weight,
                    'is_builtin' => true,
                ],
            );

            foreach ($templates as $template) {
                $name = $template->label();

                $user->measurementTypes()->firstOrCreate(
                    ['normalized_name' => MeasurementType::normalizeName($name)],
                    [
                        'name' => $name,
                        'dimension' => MeasurementDimension::Length,
                        'is_builtin' => false,
                    ],
                );
            }
        });
    }
}
