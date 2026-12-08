<?php

use App\MeasurementDimension;
use App\Models\MeasurementType;
use App\Models\User;
use App\UnitPreference;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page from preferences', function () {
    $response = $this->get(route('preferences.edit'));

    $response->assertRedirect(route('login'));
});

test('preferences page is displayed with the current preferences', function () {
    $user = User::factory()->create([
        'unit_preference' => UnitPreference::Imperial,
        'timezone' => 'America/New_York',
    ]);

    $response = $this->actingAs($user)->get(route('preferences.edit'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('settings/Preferences')
        ->where('preferences.unit_preference', UnitPreference::Imperial->value)
        ->where('preferences.timezone', 'America/New_York')
        ->has('timezones')
    );
});

test('preferences can be updated', function () {
    $user = User::factory()->create([
        'unit_preference' => UnitPreference::Metric,
        'timezone' => 'UTC',
    ]);

    $response = $this->actingAs($user)->patch(route('preferences.update'), [
        'unit_preference' => UnitPreference::Imperial->value,
        'timezone' => 'Europe/London',
    ]);

    $response->assertRedirect(route('preferences.edit'));

    $user->refresh();

    expect($user->unit_preference)->toBe(UnitPreference::Imperial)
        ->and($user->timezone)->toBe('Europe/London');
});

test('preferences require a supported unit preference and valid timezone', function () {
    $user = User::factory()->create([
        'unit_preference' => UnitPreference::Metric,
        'timezone' => 'UTC',
    ]);

    $response = $this->actingAs($user)->patch(route('preferences.update'), [
        'unit_preference' => 'stone',
        'timezone' => 'Mars/Olympus_Mons',
    ]);

    $response->assertSessionHasErrors([
        'unit_preference',
        'timezone',
    ]);

    $user->refresh();

    expect($user->unit_preference)->toBe(UnitPreference::Metric)
        ->and($user->timezone)->toBe('UTC');
});

test('updating preferences does not alter the measurement catalog', function () {
    $user = User::factory()->create();

    $weight = MeasurementType::factory()
        ->for($user)
        ->weight()
        ->create();

    $waist = MeasurementType::factory()
        ->for($user)
        ->create(['name' => 'Waist', 'normalized_name' => 'waist']);

    $this->actingAs($user)->patch(route('preferences.update'), [
        'unit_preference' => UnitPreference::Imperial->value,
        'timezone' => 'Europe/London',
    ])->assertRedirect(route('preferences.edit'));

    $weight->refresh();
    $waist->refresh();

    expect($weight->name)->toBe('Weight')
        ->and($weight->dimension)->toBe(MeasurementDimension::Weight)
        ->and($weight->is_builtin)->toBeTrue()
        ->and($weight->archived_at)->toBeNull()
        ->and($waist->name)->toBe('Waist')
        ->and($waist->dimension)->toBe(MeasurementDimension::Length)
        ->and($waist->archived_at)->toBeNull()
        ->and($user->measurementTypes()->count())->toBe(2);
});

test('updating preferences does not change another users preferences', function () {
    $user = User::factory()->create([
        'unit_preference' => UnitPreference::Metric,
        'timezone' => 'UTC',
    ]);

    $otherUser = User::factory()->create([
        'unit_preference' => UnitPreference::Metric,
        'timezone' => 'UTC',
    ]);

    $this->actingAs($user)->patch(route('preferences.update'), [
        'unit_preference' => UnitPreference::Imperial->value,
        'timezone' => 'America/New_York',
    ])->assertRedirect(route('preferences.edit'));

    $otherUser->refresh();

    expect($otherUser->unit_preference)->toBe(UnitPreference::Metric)
        ->and($otherUser->timezone)->toBe('UTC');
});
