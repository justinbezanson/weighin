<?php

namespace App\Policies;

use App\Models\MeasurementType;
use App\Models\User;

class MeasurementTypePolicy
{
    /**
     * Determine whether the user can view the measurement type.
     */
    public function view(User $user, MeasurementType $measurementType): bool
    {
        return $measurementType->user_id === $user->id;
    }

    /**
     * Determine whether the user can update the measurement type.
     */
    public function update(User $user, MeasurementType $measurementType): bool
    {
        return $this->view($user, $measurementType) && ! $measurementType->is_builtin;
    }

    /**
     * Determine whether the user can archive the measurement type.
     */
    public function archive(User $user, MeasurementType $measurementType): bool
    {
        return $this->view($user, $measurementType) && ! $measurementType->is_builtin;
    }

    /**
     * Determine whether the user can restore the measurement type.
     */
    public function restore(User $user, MeasurementType $measurementType): bool
    {
        return $this->view($user, $measurementType) && ! $measurementType->is_builtin;
    }

    /**
     * Determine whether the user can delete the measurement type.
     */
    public function delete(User $user, MeasurementType $measurementType): bool
    {
        return $this->view($user, $measurementType) && ! $measurementType->is_builtin;
    }
}
