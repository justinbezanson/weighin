<?php

namespace Database\Factories;

use App\Models\MeasurementEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MeasurementEntry>
 */
class MeasurementEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'measurement_date' => now()->toDateString(),
            'timezone' => 'UTC',
            'version' => 1,
        ];
    }

    /**
     * Indicate that the entry belongs to a specific measurement date.
     */
    public function onDate(string $date): static
    {
        return $this->state(fn (array $attributes) => [
            'measurement_date' => $date,
        ]);
    }
}
