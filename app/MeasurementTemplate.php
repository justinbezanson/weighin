<?php

namespace App;

enum MeasurementTemplate: string
{
    case Waist = 'waist';
    case Hips = 'hips';
    case Chest = 'chest';
    case LeftBicep = 'left-bicep';
    case RightBicep = 'right-bicep';
    case LeftThigh = 'left-thigh';
    case RightThigh = 'right-thigh';

    /**
     * Get the measurement type name for the template.
     */
    public function label(): string
    {
        return match ($this) {
            self::Waist => 'Waist',
            self::Hips => 'Hips',
            self::Chest => 'Chest',
            self::LeftBicep => 'Left Bicep',
            self::RightBicep => 'Right Bicep',
            self::LeftThigh => 'Left Thigh',
            self::RightThigh => 'Right Thigh',
        };
    }

    /**
     * Get the selectable template options.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $template) => [
                'value' => $template->value,
                'label' => $template->label(),
            ],
            self::cases(),
        );
    }
}
