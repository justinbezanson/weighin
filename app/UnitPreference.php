<?php

namespace App;

enum UnitPreference: string
{
    case Metric = 'metric';
    case Imperial = 'imperial';

    private const KILOGRAMS_PER_POUND = 0.45359237;

    private const MAXIMUM_KILOGRAMS = 500;

    /**
     * Get the human-readable label for the unit preference.
     */
    public function label(): string
    {
        return match ($this) {
            self::Metric => 'Metric (kilograms and centimetres)',
            self::Imperial => 'Imperial (pounds and inches)',
        };
    }

    /**
     * Get the symbol used for weight in the unit preference.
     */
    public function weightSymbol(): string
    {
        return match ($this) {
            self::Metric => 'kg',
            self::Imperial => 'lb',
        };
    }

    /**
     * Get the largest weight accepted as input in the unit preference.
     */
    public function maximumWeightInput(): string
    {
        return match ($this) {
            self::Metric => (string) self::MAXIMUM_KILOGRAMS,
            self::Imperial => '1102.3',
        };
    }

    /**
     * Get the largest weight accepted in stored kilograms.
     */
    public function maximumWeightKilograms(): string
    {
        return number_format(self::MAXIMUM_KILOGRAMS, 4, '.', '');
    }

    /**
     * Convert a weight entered in the unit preference to stored kilograms.
     */
    public function convertWeightToKilograms(string $weight): string
    {
        $kilograms = match ($this) {
            self::Metric => (float) $weight,
            self::Imperial => (float) $weight * self::KILOGRAMS_PER_POUND,
        };

        return number_format(round($kilograms, 4), 4, '.', '');
    }

    /**
     * Format stored kilograms as a one-decimal weight in the unit preference.
     */
    public function formatWeightFromKilograms(string $kilograms): string
    {
        $weight = match ($this) {
            self::Metric => (float) $kilograms,
            self::Imperial => (float) $kilograms / self::KILOGRAMS_PER_POUND,
        };

        return number_format(round($weight, 1), 1, '.', '');
    }
}
