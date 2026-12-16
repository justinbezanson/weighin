<?php

namespace Database\Seeders;

use App\MeasurementDimension;
use App\Models\MeasurementEntry;
use App\Models\MeasurementType;
use App\Models\User;
use App\UnitPreference;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoMeasurementHistorySeeder extends Seeder
{
    /**
     * Seed realistic local demo measurement history.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DemoMeasurementHistorySeeder is for local demonstration only and will not run in production.');

            return;
        }

        $user = User::query()->firstOrCreate(
            ['email' => 'demo@weighin.test'],
            [
                'name' => 'Demo User',
                'password' => 'password',
                'email_verified_at' => now(),
                'unit_preference' => UnitPreference::Metric,
                'timezone' => 'America/New_York',
                'setup_completed_at' => now(),
            ],
        );

        $user->forceFill([
            'unit_preference' => $user->unit_preference ?? UnitPreference::Metric,
            'timezone' => $user->timezone ?? 'America/New_York',
            'setup_completed_at' => $user->setup_completed_at ?? now(),
        ])->save();

        $weight = $user->measurementTypes()->firstOrCreate(
            ['normalized_name' => MeasurementType::normalizeName('Weight')],
            [
                'name' => 'Weight',
                'dimension' => MeasurementDimension::Weight,
                'is_builtin' => true,
            ],
        );

        $waist = $user->measurementTypes()->firstOrCreate(
            ['normalized_name' => MeasurementType::normalizeName('Waist')],
            [
                'name' => 'Waist',
                'dimension' => MeasurementDimension::Length,
                'is_builtin' => false,
            ],
        );

        $chest = $user->measurementTypes()->firstOrCreate(
            ['normalized_name' => MeasurementType::normalizeName('Chest')],
            [
                'name' => 'Chest',
                'dimension' => MeasurementDimension::Length,
                'is_builtin' => false,
            ],
        );

        $entries = [
            ['days_ago' => 30, 'weight' => '86.2000', 'waist' => '92.0000', 'chest' => '101.0000'],
            ['days_ago' => 24, 'weight' => '85.4000', 'waist' => '91.3000', 'chest' => null],
            ['days_ago' => 18, 'weight' => '84.9000', 'waist' => '90.5000', 'chest' => '100.2000'],
            ['days_ago' => 12, 'weight' => '84.1000', 'waist' => null, 'chest' => '99.8000'],
            ['days_ago' => 6, 'weight' => '83.6000', 'waist' => '89.2000', 'chest' => '99.4000'],
            ['days_ago' => 1, 'weight' => '82.9000', 'waist' => '88.7000', 'chest' => '99.0000'],
        ];

        foreach ($entries as $entryData) {
            $date = Carbon::now($user->timezone)->subDays($entryData['days_ago'])->toDateString();

            $entry = MeasurementEntry::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'measurement_date' => $date,
                ],
                [
                    'timezone' => $user->timezone,
                    'version' => 1,
                ],
            );

            $values = [
                $weight->id => $entryData['weight'],
                $waist->id => $entryData['waist'],
                $chest->id => $entryData['chest'],
            ];

            foreach ($values as $typeId => $value) {
                if ($value === null) {
                    continue;
                }

                $entry->values()->updateOrCreate(
                    ['measurement_type_id' => $typeId],
                    ['value' => $value],
                );
            }
        }

        $this->command?->info("Demo measurement history seeded for {$user->email}.");
    }
}
