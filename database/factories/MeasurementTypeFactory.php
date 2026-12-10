<?php

namespace Database\Factories;

use App\MeasurementDimension;
use App\Models\MeasurementType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MeasurementType>
 */
class MeasurementTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word().' '.fake()->unique()->word();

        return [
            'user_id' => User::factory(),
            'name' => Str::title($name),
            'normalized_name' => MeasurementType::normalizeName($name),
            'dimension' => MeasurementDimension::Length,
            'is_builtin' => false,
            'archived_at' => null,
        ];
    }

    /**
     * Indicate that the measurement type has a specific name.
     */
    public function named(string $name): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => Str::squish($name),
            'normalized_name' => MeasurementType::normalizeName($name),
        ]);
    }

    /**
     * Indicate that the measurement type is the built-in Weight type.
     */
    public function weight(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Weight',
            'normalized_name' => MeasurementType::normalizeName('Weight'),
            'dimension' => MeasurementDimension::Weight,
            'is_builtin' => true,
        ]);
    }

    /**
     * Indicate that the measurement type is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'archived_at' => now(),
        ]);
    }
}
