<?php

namespace App\Models;

use Database\Factories\MeasurementEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property Carbon $measurement_date
 * @property string $timezone
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable(['measurement_date', 'timezone', 'version'])]
class MeasurementEntry extends Model
{
    /** @use HasFactory<MeasurementEntryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'measurement_date' => 'date:Y-m-d',
            'version' => 'integer',
        ];
    }

    /**
     * Get the user that owns the measurement entry.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the values recorded in the measurement entry.
     *
     * @return HasMany<MeasurementValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(MeasurementValue::class);
    }
}
