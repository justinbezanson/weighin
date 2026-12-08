<?php

use App\MeasurementDimension;
use App\MeasurementTemplate;
use App\Models\MeasurementType;
use App\Models\User;
use App\UnitPreference;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page from setup', function () {
    $response = $this->get(route('setup.edit'));

    $response->assertRedirect(route('login'));
});

test('unverified users are redirected to email verification from setup', function () {
    $user = User::factory()->withoutSetup()->unverified()->create();

    $response = $this->actingAs($user)->get(route('setup.edit'));

    $response->assertRedirect(route('verification.notice'));
});

test('users who completed setup are redirected away from setup', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('setup.edit'));

    $response->assertRedirect(route('dashboard'));
});

test('users with incomplete setup can see the setup page', function () {
    $user = User::factory()->withoutSetup()->create();

    $response = $this->actingAs($user)->get(route('setup.edit'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('setup/Setup')
        ->where('defaults.unit_preference', null)
        ->where('defaults.timezone', null)
        ->has('templates', 7)
        ->where('templates.0.value', MeasurementTemplate::Waist->value)
        ->where('templates.0.label', 'Waist')
        ->has('timezones')
    );
});

test('users with incomplete setup are redirected to setup from measurement pages', function () {
    $user = User::factory()->withoutSetup()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route('setup.edit'));
});

test('users with incomplete setup are redirected to setup from preferences', function () {
    $user = User::factory()->withoutSetup()->create();

    $response = $this->actingAs($user)->get(route('preferences.edit'));

    $response->assertRedirect(route('setup.edit'));
});

test('setup requires a supported unit preference and valid timezone', function () {
    $user = User::factory()->withoutSetup()->create();

    $response = $this->actingAs($user)->post(route('setup.store'), [
        'unit_preference' => 'stone',
        'timezone' => 'Mars/Olympus_Mons',
        'templates' => ['not-a-template'],
    ]);

    $response->assertSessionHasErrors([
        'unit_preference',
        'timezone',
        'templates.0',
    ]);

    $user->refresh();

    expect($user->setup_completed_at)->toBeNull()
        ->and($user->unit_preference)->toBeNull()
        ->and($user->timezone)->toBeNull();

    $this->assertDatabaseCount('measurement_types', 0);
});

test('completing setup persists preferences and creates exactly one built-in Weight type', function () {
    $user = User::factory()->withoutSetup()->create();

    $response = $this->actingAs($user)->post(route('setup.store'), [
        'unit_preference' => UnitPreference::Metric->value,
        'timezone' => 'Europe/London',
        'templates' => [],
    ]);

    $response->assertRedirect(route('dashboard'));

    $user->refresh();

    expect($user->unit_preference)->toBe(UnitPreference::Metric)
        ->and($user->timezone)->toBe('Europe/London')
        ->and($user->setup_completed_at)->not->toBeNull();

    $this->assertDatabaseCount('measurement_types', 1);
    $this->assertDatabaseHas('measurement_types', [
        'user_id' => $user->id,
        'name' => 'Weight',
        'normalized_name' => 'weight',
        'dimension' => MeasurementDimension::Weight->value,
        'is_builtin' => true,
        'archived_at' => null,
    ]);
});

test('setup creates only the selected templates as active length types', function () {
    $user = User::factory()->withoutSetup()->create();

    $selected = [
        MeasurementTemplate::Waist,
        MeasurementTemplate::LeftBicep,
        MeasurementTemplate::RightThigh,
    ];

    $response = $this->actingAs($user)->post(route('setup.store'), [
        'unit_preference' => UnitPreference::Imperial->value,
        'timezone' => 'America/New_York',
        'templates' => array_map(fn (MeasurementTemplate $template) => $template->value, $selected),
    ]);

    $response->assertRedirect(route('dashboard'));

    foreach ($selected as $template) {
        $this->assertDatabaseHas('measurement_types', [
            'user_id' => $user->id,
            'name' => $template->label(),
            'normalized_name' => MeasurementType::normalizeName($template->label()),
            'dimension' => MeasurementDimension::Length->value,
            'is_builtin' => false,
            'archived_at' => null,
        ]);
    }

    foreach ([MeasurementTemplate::Hips, MeasurementTemplate::Chest, MeasurementTemplate::RightBicep] as $template) {
        $this->assertDatabaseMissing('measurement_types', [
            'user_id' => $user->id,
            'normalized_name' => MeasurementType::normalizeName($template->label()),
        ]);
    }

    expect($user->measurementTypes()->count())->toBe(count($selected) + 1);
});

test('retrying setup cannot duplicate Weight or selected measurement types', function () {
    $user = User::factory()->withoutSetup()->create();

    $data = [
        'unit_preference' => UnitPreference::Metric->value,
        'timezone' => 'Europe/London',
        'templates' => [
            MeasurementTemplate::Waist->value,
            MeasurementTemplate::LeftBicep->value,
        ],
    ];

    $this->actingAs($user)->post(route('setup.store'), $data)
        ->assertRedirect(route('dashboard'));

    $completedAt = $user->refresh()->setup_completed_at;

    $retry = $this->actingAs($user)->post(route('setup.store'), [
        ...$data,
        'unit_preference' => UnitPreference::Imperial->value,
        'templates' => [
            MeasurementTemplate::Waist->value,
            MeasurementTemplate::LeftBicep->value,
            MeasurementTemplate::Hips->value,
        ],
    ]);

    $retry->assertRedirect(route('dashboard'));

    $user->refresh();

    expect($user->unit_preference)->toBe(UnitPreference::Imperial)
        ->and($user->setup_completed_at->equalTo($completedAt))->toBeTrue()
        ->and($user->measurementTypes()->where('normalized_name', 'weight')->count())->toBe(1)
        ->and($user->measurementTypes()->where('normalized_name', 'waist')->count())->toBe(1)
        ->and($user->measurementTypes()->where('normalized_name', 'left bicep')->count())->toBe(1)
        ->and($user->measurementTypes()->where('normalized_name', 'hips')->count())->toBe(1)
        ->and($user->measurementTypes()->count())->toBe(4);
});

test('setup only creates measurement types for the authenticated user', function () {
    $user = User::factory()->withoutSetup()->create();
    $otherUser = User::factory()->create();

    $otherUsersType = MeasurementType::factory()
        ->for($otherUser)
        ->create(['name' => 'Waist', 'normalized_name' => 'waist']);

    $this->actingAs($user)->post(route('setup.store'), [
        'unit_preference' => UnitPreference::Metric->value,
        'timezone' => 'UTC',
        'templates' => [MeasurementTemplate::Waist->value],
    ])->assertRedirect(route('dashboard'));

    expect($user->measurementTypes()->count())->toBe(2)
        ->and($otherUser->measurementTypes()->count())->toBe(1)
        ->and($otherUsersType->refresh()->name)->toBe('Waist')
        ->and($otherUser->measurementTypes()->where('normalized_name', 'weight')->exists())->toBeFalse();
});
