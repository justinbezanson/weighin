<?php

use App\MeasurementDimension;
use App\Models\MeasurementType;
use App\Models\User;
use App\UnitPreference;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page from measurements', function () {
    $this->get(route('measurements.index'))->assertRedirect(route('login'));

    $this->post(route('measurements.types.store'), [
        'name' => 'Waist',
    ])->assertRedirect(route('login'));
});

test('unverified users are redirected to email verification from measurements', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('measurements.index'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)->post(route('measurements.types.store'), [
        'name' => 'Waist',
    ])->assertRedirect(route('verification.notice'));
});

test('users with incomplete setup are redirected to setup from measurements', function () {
    $user = User::factory()->withoutSetup()->create();

    $this->actingAs($user)->get(route('measurements.index'))
        ->assertRedirect(route('setup.edit'));

    $this->actingAs($user)->post(route('measurements.types.store'), [
        'name' => 'Waist',
    ])->assertRedirect(route('setup.edit'));
});

test('the measurements page lists active and archived types for the authenticated user', function () {
    $user = User::factory()->create([
        'unit_preference' => UnitPreference::Imperial,
    ]);
    $otherUser = User::factory()->create();

    $weightType = MeasurementType::factory()->for($user)->weight()->create();
    $waistType = MeasurementType::factory()->for($user)->named('Waist')->create();
    $hipsType = MeasurementType::factory()->for($user)->named('Hips')->archived()->create();
    MeasurementType::factory()->for($otherUser)->named('Chest')->create();

    $this->actingAs($user)->get(route('measurements.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Measurements')
            ->has('types', 3)
            ->where('types.0.id', $weightType->id)
            ->where('types.0.name', 'Weight')
            ->where('types.0.dimension', 'weight')
            ->where('types.0.is_builtin', true)
            ->where('types.0.is_archived', false)
            ->where('types.0.unit', 'lb')
            ->where('types.1.id', $waistType->id)
            ->where('types.1.name', 'Waist')
            ->where('types.1.dimension', 'length')
            ->where('types.1.is_builtin', false)
            ->where('types.1.is_archived', false)
            ->where('types.1.unit', 'in')
            ->where('types.2.id', $hipsType->id)
            ->where('types.2.name', 'Hips')
            ->where('types.2.is_archived', true)
        );
});

test('the measurements page uses metric units for metric accounts', function () {
    $user = User::factory()->create([
        'unit_preference' => UnitPreference::Metric,
    ]);

    MeasurementType::factory()->for($user)->weight()->create();
    MeasurementType::factory()->for($user)->named('Waist')->create();

    $this->actingAs($user)->get(route('measurements.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('types.0.unit', 'kg')
            ->where('types.1.unit', 'cm')
        );
});

test('users can create a trimmed custom body-length measurement', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('measurements.types.store'), [
        'name' => '  Left   Bicep  ',
    ]);

    $response
        ->assertRedirect(route('measurements.index'))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Measurement added.',
        ]);

    $measurementType = $user->measurementTypes()->sole();

    expect($measurementType->name)->toBe('Left Bicep')
        ->and($measurementType->normalized_name)->toBe('left bicep')
        ->and($measurementType->dimension)->toBe(MeasurementDimension::Length)
        ->and($measurementType->is_builtin)->toBeFalse()
        ->and($measurementType->archived_at)->toBeNull();
});

test('measurement names are required', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('measurements.index'))
        ->post(route('measurements.types.store'), [
            'name' => '   ',
        ])
        ->assertRedirect(route('measurements.index'))
        ->assertSessionHasErrors(['name' => 'Enter a name for the measurement.']);

    $this->assertDatabaseCount('measurement_types', 0);
});

test('measurement names must be 255 characters or fewer', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('measurements.index'))
        ->post(route('measurements.types.store'), [
            'name' => str_repeat('a', 256),
        ])
        ->assertRedirect(route('measurements.index'))
        ->assertSessionHasErrors([
            'name' => 'Measurement names must be 255 characters or fewer.',
        ]);

    $this->assertDatabaseCount('measurement_types', 0);
});

test('measurement names are unique within an account ignoring case and spacing', function () {
    $user = User::factory()->create();

    MeasurementType::factory()->for($user)->named('Left Bicep')->create();

    $this->actingAs($user)
        ->from(route('measurements.index'))
        ->post(route('measurements.types.store'), [
            'name' => '  left   bicep ',
        ])
        ->assertRedirect(route('measurements.index'))
        ->assertSessionHasErrors(['name' => 'You already have a measurement named Left Bicep.']);

    $this->assertDatabaseCount('measurement_types', 1);
});

test('the built-in Weight name is reserved', function () {
    $user = User::factory()->create();
    MeasurementType::factory()->for($user)->weight()->create();

    $this->actingAs($user)
        ->from(route('measurements.index'))
        ->post(route('measurements.types.store'), [
            'name' => ' weight ',
        ])
        ->assertRedirect(route('measurements.index'))
        ->assertSessionHasErrors(['name' => 'You already have a measurement named Weight.']);

    $this->assertDatabaseCount('measurement_types', 1);
});

test('archived measurement names remain reserved within the account', function () {
    $user = User::factory()->create();

    MeasurementType::factory()->for($user)->named('Hips')->archived()->create();

    $this->actingAs($user)
        ->from(route('measurements.index'))
        ->post(route('measurements.types.store'), [
            'name' => 'HIPS',
        ])
        ->assertRedirect(route('measurements.index'))
        ->assertSessionHasErrors(['name' => 'You already have a measurement named Hips.']);

    $this->assertDatabaseCount('measurement_types', 1);
});

test('different accounts may reuse a measurement name', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    MeasurementType::factory()->for($otherUser)->named('Waist')->create();

    $this->actingAs($user)->post(route('measurements.types.store'), [
        'name' => 'Waist',
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('measurement_types', [
        'user_id' => $user->id,
        'name' => 'Waist',
        'normalized_name' => 'waist',
    ]);
});

test('creating a measurement does not create one for another account', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($user)->post(route('measurements.types.store'), [
        'name' => 'Waist',
    ])->assertSessionHasNoErrors();

    expect($otherUser->measurementTypes()->count())->toBe(0)
        ->and($user->measurementTypes()->count())->toBe(1);
});
