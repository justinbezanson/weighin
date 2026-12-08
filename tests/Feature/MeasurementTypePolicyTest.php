<?php

use App\Models\MeasurementType;
use App\Models\User;

test('owners can manage their custom measurement types', function () {
    $user = User::factory()->create();
    $measurementType = MeasurementType::factory()->for($user)->create();

    expect($user->can('view', $measurementType))->toBeTrue()
        ->and($user->can('update', $measurementType))->toBeTrue()
        ->and($user->can('archive', $measurementType))->toBeTrue()
        ->and($user->can('restore', $measurementType))->toBeTrue()
        ->and($user->can('delete', $measurementType))->toBeTrue();
});

test('users cannot manage another users measurement types', function () {
    $user = User::factory()->create();
    $measurementType = MeasurementType::factory()->create();

    expect($user->can('view', $measurementType))->toBeFalse()
        ->and($user->can('update', $measurementType))->toBeFalse()
        ->and($user->can('archive', $measurementType))->toBeFalse()
        ->and($user->can('restore', $measurementType))->toBeFalse()
        ->and($user->can('delete', $measurementType))->toBeFalse();
});

test('the built-in Weight type cannot be changed or destructively managed', function () {
    $user = User::factory()->create();
    $weight = MeasurementType::factory()->for($user)->weight()->create();

    expect($user->can('view', $weight))->toBeTrue()
        ->and($user->can('update', $weight))->toBeFalse()
        ->and($user->can('archive', $weight))->toBeFalse()
        ->and($user->can('restore', $weight))->toBeFalse()
        ->and($user->can('delete', $weight))->toBeFalse();
});
