<?php

namespace App\Models;

use Database\Factories\MeasurementValueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $measurement_entry_id
 * @property int $measurement_type_id
 * @property string $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read MeasurementEntry $entry
 * @property-read MeasurementType $measurementType
 */
#[Fillable(['measurement_entry_id', 'measurement_type_id', 'value'])]
class MeasurementValue extends Model
{
    /** @use HasFactory<MeasurementValueFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:4',
        ];
    }

    /**
     * Get the entry that contains the measurement value.
     *
     * @return BelongsTo<MeasurementEntry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(MeasurementEntry::class, 'measurement_entry_id');
    }

    /**
     * Get the measurement type of the value.
     *
     * @return BelongsTo<MeasurementType, $this>
     */
    public function measurementType(): BelongsTo
    {
        return $this->belongsTo(MeasurementType::class);
    }
}
