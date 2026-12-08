<?php

namespace App;

enum UnitPreference: string
{
    case Metric = 'metric';
    case Imperial = 'imperial';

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
}
