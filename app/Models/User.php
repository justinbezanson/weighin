<?php

namespace App\Models;

use App\UnitPreference;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property UnitPreference|null $unit_preference
 * @property string|null $timezone
 * @property Carbon|null $setup_completed_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'unit_preference', 'timezone', 'setup_completed_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'setup_completed_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'unit_preference' => UnitPreference::class,
        ];
    }

    /**
     * Get the measurement types owned by the user.
     *
     * @return HasMany<MeasurementType, $this>
     */
    public function measurementTypes(): HasMany
    {
        return $this->hasMany(MeasurementType::class);
    }

    /**
     * Get the measurement entries owned by the user.
     *
     * @return HasMany<MeasurementEntry, $this>
     */
    public function measurementEntries(): HasMany
    {
        return $this->hasMany(MeasurementEntry::class);
    }

    /**
     * Determine whether the user has completed setup.
     */
    public function hasCompletedSetup(): bool
    {
        return $this->setup_completed_at !== null;
    }

    /**
     * Determine whether the user still needs to complete setup.
     */
    public function hasNotCompletedSetup(): bool
    {
        return ! $this->hasCompletedSetup();
    }
}
