<?php

namespace App;

enum UnitPreference: string
{
    case Metric = 'metric';
    case Imperial = 'imperial';

    private const KILOGRAMS_PER_POUND = 0.45359237;

    private const CENTIMETRES_PER_INCH = 2.54;

    private const MAXIMUM_KILOGRAMS = 500;

    private const MAXIMUM_CENTIMETRES = 500;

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
     * Get the input and display symbol for a measurement dimension.
     */
    public function unitSymbol(MeasurementDimension $dimension): string
    {
        return match ($dimension) {
            MeasurementDimension::Weight => match ($this) {
                self::Metric => 'kg',
                self::Imperial => 'lb',
            },
            MeasurementDimension::Length => match ($this) {
                self::Metric => 'cm',
                self::Imperial => 'in',
            },
        };
    }

    /**
     * Get the largest input accepted in the unit preference for a dimension.
     */
    public function maximumInput(MeasurementDimension $dimension): string
    {
        return match ($dimension) {
            MeasurementDimension::Weight => match ($this) {
                self::Metric => (string) self::MAXIMUM_KILOGRAMS,
                self::Imperial => '1102.3',
            },
            MeasurementDimension::Length => match ($this) {
                self::Metric => (string) self::MAXIMUM_CENTIMETRES,
                self::Imperial => '196.8',
            },
        };
    }

    /**
     * Get the largest accepted value in stored metric units for a dimension.
     */
    public function maximumMetric(MeasurementDimension $dimension): string
    {
        $maximum = match ($dimension) {
            MeasurementDimension::Weight => self::MAXIMUM_KILOGRAMS,
            MeasurementDimension::Length => self::MAXIMUM_CENTIMETRES,
        };

        return number_format($maximum, 4, '.', '');
    }

    /**
     * Convert an input value to stored metric units for a dimension.
     */
    public function toMetric(MeasurementDimension $dimension, string $value): string
    {
        $metric = match ($dimension) {
            MeasurementDimension::Weight => match ($this) {
                self::Metric => (float) $value,
                self::Imperial => (float) $value * self::KILOGRAMS_PER_POUND,
            },
            MeasurementDimension::Length => match ($this) {
                self::Metric => (float) $value,
                self::Imperial => (float) $value * self::CENTIMETRES_PER_INCH,
            },
        };

        return number_format(round($metric, 4), 4, '.', '');
    }

    /**
     * Format a stored metric value as a one-decimal display value.
     */
    public function fromMetric(MeasurementDimension $dimension, string $metric): string
    {
        $value = match ($dimension) {
            MeasurementDimension::Weight => match ($this) {
                self::Metric => (float) $metric,
                self::Imperial => (float) $metric / self::KILOGRAMS_PER_POUND,
            },
            MeasurementDimension::Length => match ($this) {
                self::Metric => (float) $metric,
                self::Imperial => (float) $metric / self::CENTIMETRES_PER_INCH,
            },
        };

        return number_format(round($value, 1), 1, '.', '');
    }
}
