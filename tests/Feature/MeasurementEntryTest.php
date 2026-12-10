<?php

use App\Models\MeasurementEntry;
use App\Models\MeasurementType;
use App\Models\MeasurementValue;
use App\Models\User;
use App\UnitPreference;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

function weighInWeightTypeFor(User $user): MeasurementType
{
    return MeasurementType::factory()->for($user)->weight()->create();
}

test('guests are redirected to the login page from the dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('guests are redirected to the login page when submitting measurements', function () {
    $this->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'weight' => '72.3',
    ])->assertRedirect(route('login'));
});

test('unverified users are redirected to email verification from measurement pages', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'weight' => '72.3',
    ])->assertRedirect(route('verification.notice'));
});

test('users with incomplete setup are redirected to setup from measurement pages', function () {
    $user = User::factory()->withoutSetup()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertRedirect(route('setup.edit'));

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'weight' => '72.3',
    ])->assertRedirect(route('setup.edit'));
});

test('the dashboard defaults to today in the users timezone', function () {
    $this->travelTo('2026-12-09 23:30:00');

    $user = User::factory()->create([
        'timezone' => 'Pacific/Auckland',
        'unit_preference' => UnitPreference::Metric,
    ]);

    weighInWeightTypeFor($user);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('today', '2026-12-10')
        ->where('timezone', 'Pacific/Auckland')
        ->where('entry.measurement_date', '2026-12-10')
        ->where('entry.version', 0)
        ->where('entry.weight', null)
        ->where('weight.available', true)
        ->where('weight.unit', 'kg')
        ->where('weight.max', '500')
    );
});

test('the dashboard preloads the current days weight in the users preferred unit', function (UnitPreference $preference, string $unit, string $maximum, string $displayedWeight) {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => $preference,
    ]);

    $weightType = weighInWeightTypeFor($user);

    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create();

    MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($weightType, 'measurementType')
        ->create(['value' => '69.9893']);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('entry.measurement_date', '2026-12-09')
        ->where('entry.version', 1)
        ->where('entry.weight', $displayedWeight)
        ->where('weight.unit', $unit)
        ->where('weight.max', $maximum)
    );
})->with([
    'metric' => [UnitPreference::Metric, 'kg', '500', '70.0'],
    'imperial' => [UnitPreference::Imperial, 'lb', '1102.3', '154.3'],
]);

test('the dashboard only preloads the authenticated users current day', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);
    $otherUser = User::factory()->create(['timezone' => 'UTC']);

    $weightType = weighInWeightTypeFor($user);
    $otherWeightType = weighInWeightTypeFor($otherUser);

    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create();
    $otherEntry = MeasurementEntry::factory()->for($otherUser)->onDate('2026-12-09')->create();

    MeasurementValue::factory()->for($entry, 'entry')->for($weightType, 'measurementType')->create(['value' => '80.0000']);
    MeasurementValue::factory()->for($otherEntry, 'entry')->for($otherWeightType, 'measurementType')->create(['value' => '90.0000']);

    MeasurementEntry::factory()->for($otherUser)->onDate('2026-12-08')->create();

    $response = $this->actingAs($otherUser)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('entry.measurement_date', '2026-12-09')
        ->where('entry.weight', '90.0')
    );
});

test('metric weight is stored as kilograms with four decimal places', function (string $input, string $storedValue) {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);

    weighInWeightTypeFor($user);

    $response = $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'weight' => $input,
    ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Measurements saved.',
        ]);

    $entry = $user->measurementEntries()->sole();
    $value = $entry->values()->sole();

    expect($value->value)->toBe($storedValue)
        ->and($entry->measurement_date->toDateString())->toBe('2026-12-09')
        ->and($entry->timezone)->toBe('UTC')
        ->and($entry->version)->toBe(1)
        ->and($entry->created_at->toDateTimeString())->toBe('2026-12-09 09:00:00')
        ->and($entry->updated_at->toDateTimeString())->toBe('2026-12-09 09:00:00');
})->with([
    'one decimal place' => ['72.3', '72.3000'],
    'whole number' => ['72', '72.0000'],
]);

test('imperial weight is converted exactly to stored kilograms', function (string $input, string $storedValue) {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Imperial,
    ]);

    weighInWeightTypeFor($user);

    $response = $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'weight' => $input,
    ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    $value = $user->measurementEntries()->sole()->values()->sole();

    expect($value->value)->toBe($storedValue);
})->with([
    'one decimal place' => ['154.3', '69.9893'],
    'safety boundary' => ['1102.3', '499.9949'],
]);

test('weight validation rejects invalid values without writing anything', function (UnitPreference $preference, string $weight, string $message) {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => $preference,
    ]);

    weighInWeightTypeFor($user);

    $response = $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('measurements.store'), [
            'measurement_date' => '2026-12-09',
            'version' => 0,
            'weight' => $weight,
        ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors(['weight' => $message]);

    $this->assertDatabaseCount('measurement_entries', 0);
    $this->assertDatabaseCount('measurement_values', 0);
})->with([
    'zero' => [UnitPreference::Metric, '0', 'Weight must be greater than zero.'],
    'negative' => [UnitPreference::Metric, '-5', 'Weight must be greater than zero.'],
    'two decimal places' => [UnitPreference::Metric, '72.35', 'Enter weight with at most one decimal place.'],
    'above the metric limit' => [UnitPreference::Metric, '500.1', 'Weight must be 500 kg or less.'],
    'above the imperial limit' => [UnitPreference::Imperial, '1102.4', 'Weight must be 1102.3 lb or less.'],
    'not a number' => [UnitPreference::Metric, 'heavy', 'Enter weight as a number.'],
]);

test('a new entry requires a weight', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);
    weighInWeightTypeFor($user);

    $response = $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('measurements.store'), [
            'measurement_date' => '2026-12-09',
            'version' => 0,
            'weight' => '',
        ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors(['weight' => 'Enter a weight before saving measurements.']);

    $this->assertDatabaseCount('measurement_entries', 0);
});

test('future measurement dates are rejected', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'Pacific/Auckland',
        'unit_preference' => UnitPreference::Metric,
    ]);
    weighInWeightTypeFor($user);

    $response = $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('measurements.store'), [
            'measurement_date' => '2026-12-11',
            'version' => 0,
            'weight' => '72.3',
        ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors(['measurement_date' => 'Measurement date cannot be in the future.']);

    $this->assertDatabaseCount('measurement_entries', 0);
});

test('submitting weight again for the same date updates the entry instead of duplicating it', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);
    $weightType = weighInWeightTypeFor($user);

    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create();
    MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($weightType, 'measurementType')
        ->create(['value' => '70.0000']);

    $this->travelTo('2026-12-09 11:00:00');

    $response = $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 1,
        'weight' => '71.2',
    ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Measurements updated.',
        ]);

    $this->assertDatabaseCount('measurement_entries', 1);
    $this->assertDatabaseCount('measurement_values', 1);

    $entry->refresh();

    expect($entry->version)->toBe(2)
        ->and($entry->created_at->toDateTimeString())->toBe('2026-12-09 09:00:00')
        ->and($entry->updated_at->toDateTimeString())->toBe('2026-12-09 11:00:00')
        ->and($entry->values()->sole()->value)->toBe('71.2000');
});

test('clearing a preloaded weight leaves the stored value unchanged', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);
    $weightType = weighInWeightTypeFor($user);

    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create();
    $value = MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($weightType, 'measurementType')
        ->create(['value' => '70.0000']);

    $this->travelTo('2026-12-09 11:00:00');

    $response = $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 1,
        'weight' => '',
    ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'No changes to save.',
        ]);

    $entry->refresh();
    $value->refresh();

    expect($entry->version)->toBe(1)
        ->and($entry->updated_at->toDateTimeString())->toBe('2026-12-09 09:00:00')
        ->and($value->value)->toBe('70.0000')
        ->and($value->updated_at->toDateTimeString())->toBe('2026-12-09 09:00:00');
});

test('an unchanged rounded display value is not converted or written again', function (UnitPreference $preference, string $weight) {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => $preference,
    ]);
    $weightType = weighInWeightTypeFor($user);

    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create();
    $value = MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($weightType, 'measurementType')
        ->create(['value' => '69.9893']);

    $this->travelTo('2026-12-09 11:00:00');

    $response = $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 1,
        'weight' => $weight,
    ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'No changes to save.',
        ]);

    $entry->refresh();
    $value->refresh();

    expect($entry->version)->toBe(1)
        ->and($entry->updated_at->toDateTimeString())->toBe('2026-12-09 09:00:00')
        ->and($value->value)->toBe('69.9893')
        ->and($value->updated_at->toDateTimeString())->toBe('2026-12-09 09:00:00');
})->with([
    'metric display' => [UnitPreference::Metric, '70.0'],
    'imperial display' => [UnitPreference::Imperial, '154.3'],
]);

test('stale submissions are rejected and the current value is preserved', function (int $submittedVersion) {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);
    $weightType = weighInWeightTypeFor($user);

    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create(['version' => 2]);
    $value = MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($weightType, 'measurementType')
        ->create(['value' => '70.0000']);

    $response = $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => $submittedVersion,
        'weight' => '99.9',
    ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors(['measurement' => 'These measurements changed in another tab or device. Review the current values and submit again.'])
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'These measurements changed in another tab or device.',
        ]);

    $entry->refresh();
    $value->refresh();

    expect($entry->version)->toBe(2)
        ->and($value->value)->toBe('70.0000');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('entry.version', 2)
            ->where('entry.weight', '70.0')
        );
})->with([
    'stale update' => [1],
    'stale creation' => [0],
]);

test('account and date uniqueness is enforced by the database', function () {
    $user = User::factory()->create();

    MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create();

    expect(fn () => MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create())
        ->toThrow(QueryException::class);
});

test('entry and measurement type uniqueness is enforced by the database', function () {
    $user = User::factory()->create();
    $weightType = weighInWeightTypeFor($user);
    $entry = MeasurementEntry::factory()->for($user)->create();

    MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($weightType, 'measurementType')
        ->create();

    expect(fn () => MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($weightType, 'measurementType')
        ->create())
        ->toThrow(QueryException::class);
});

test('submitting weight only changes the authenticated users entry', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);
    $otherUser = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);

    weighInWeightTypeFor($user);
    $otherWeightType = weighInWeightTypeFor($otherUser);

    $otherEntry = MeasurementEntry::factory()->for($otherUser)->onDate('2026-12-09')->create();
    $otherValue = MeasurementValue::factory()
        ->for($otherEntry, 'entry')
        ->for($otherWeightType, 'measurementType')
        ->create(['value' => '90.0000']);

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'weight' => '72.3',
    ])->assertRedirect(route('dashboard'));

    $this->assertDatabaseHas('measurement_entries', [
        'user_id' => $user->id,
        'measurement_date' => '2026-12-09',
    ]);

    $otherValue->refresh();

    expect($otherValue->value)->toBe('90.0000')
        ->and($otherUser->measurementEntries()->count())->toBe(1)
        ->and($user->measurementEntries()->count())->toBe(1);
});

test('confirmed account deletion removes measurement entries and values', function () {
    $user = User::factory()->create();
    $weightType = weighInWeightTypeFor($user);
    $entry = MeasurementEntry::factory()->for($user)->create();
    $value = MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($weightType, 'measurementType')
        ->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('home'));

    $this->assertModelMissing($entry);
    $this->assertModelMissing($value);
    $this->assertModelMissing($weightType);
    $this->assertDatabaseMissing('measurement_entries', ['user_id' => $user->id]);
    $this->assertDatabaseMissing('measurement_values', ['measurement_entry_id' => $entry->id]);
});
