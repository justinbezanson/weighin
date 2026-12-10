<?php

namespace App\Models;

use App\MeasurementDimension;
use Database\Factories\MeasurementTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $normalized_name
 * @property MeasurementDimension $dimension
 * @property bool $is_builtin
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable(['name', 'normalized_name', 'dimension', 'is_builtin', 'archived_at'])]
class MeasurementType extends Model
{
    /** @use HasFactory<MeasurementTypeFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dimension' => MeasurementDimension::class,
            'is_builtin' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the measurement type.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the values recorded for the measurement type.
     *
     * @return HasMany<MeasurementValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(MeasurementValue::class);
    }

    /**
     * Scope the query to active measurement types.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * Normalize a measurement type name for uniqueness checks.
     */
    public static function normalizeName(string $name): string
    {
        return Str::lower(Str::squish($name));
    }
}
