<?php

namespace Database\Factories;

use App\Models\MeasurementEntry;
use App\Models\MeasurementType;
use App\Models\MeasurementValue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MeasurementValue>
 */
class MeasurementValueFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'measurement_entry_id' => MeasurementEntry::factory(),
            'measurement_type_id' => MeasurementType::factory(),
            'value' => '70.0000',
        ];
    }
}
