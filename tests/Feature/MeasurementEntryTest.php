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
        'values' => [1 => '72.3'],
    ])->assertRedirect(route('login'));
});

test('unverified users are redirected to email verification from measurement pages', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'values' => [1 => '72.3'],
    ])->assertRedirect(route('verification.notice'));
});

test('users with incomplete setup are redirected to setup from measurement pages', function () {
    $user = User::factory()->withoutSetup()->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertRedirect(route('setup.edit'));

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'values' => [1 => '72.3'],
    ])->assertRedirect(route('setup.edit'));
});

test('the dashboard defaults to today in the users timezone', function () {
    $this->travelTo('2026-12-09 23:30:00');

    $user = User::factory()->create([
        'timezone' => 'Pacific/Auckland',
        'unit_preference' => UnitPreference::Metric,
    ]);

    $weightType = weighInWeightTypeFor($user);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('today', '2026-12-10')
        ->where('timezone', 'Pacific/Auckland')
        ->where('entry.measurement_date', '2026-12-10')
        ->where('entry.version', 0)
        ->has('types', 1)
        ->where('types.0.id', $weightType->id)
        ->where('types.0.name', 'Weight')
        ->where('types.0.dimension', 'weight')
        ->where('types.0.is_builtin', true)
        ->where('types.0.unit', 'kg')
        ->where('types.0.max', '500')
        ->where('types.0.value', null)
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
        ->where('types.0.value', $displayedWeight)
        ->where('types.0.unit', $unit)
        ->where('types.0.max', $maximum)
    );
})->with([
    'metric' => [UnitPreference::Metric, 'kg', '500', '70.0'],
    'imperial' => [UnitPreference::Imperial, 'lb', '1102.3', '154.3'],
]);

test('the dashboard lists every active measurement type except archived ones', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Imperial,
    ]);

    $weightType = weighInWeightTypeFor($user);
    $waistType = MeasurementType::factory()->for($user)->named('Waist')->create();
    MeasurementType::factory()->for($user)->named('Hips')->archived()->create();

    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create();

    MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($weightType, 'measurementType')
        ->create(['value' => '69.9893']);

    MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($waistType, 'measurementType')
        ->create(['value' => '101.6000']);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->has('types', 2)
        ->where('types.0.name', 'Weight')
        ->where('types.0.value', '154.3')
        ->where('types.1.name', 'Waist')
        ->where('types.1.dimension', 'length')
        ->where('types.1.is_builtin', false)
        ->where('types.1.unit', 'in')
        ->where('types.1.max', '196.8')
        ->where('types.1.value', '40.0')
    );
});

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
        ->has('types', 1)
        ->where('types.0.id', $otherWeightType->id)
        ->where('types.0.value', '90.0')
    );
});

test('the dashboard renders safely when the account has no measurement types', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('types', 0)
        );
});

test('metric weight is stored as kilograms with four decimal places', function (string $input, string $storedValue) {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);

    $weightType = weighInWeightTypeFor($user);

    $response = $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'values' => [$weightType->id => $input],
    ]);

    $response
        ->assertRedirect(route('dashboard', ['date' => '2026-12-09']))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Measurements saved.',
        ]);

    $entry = $user->measurementEntries()->sole();
    $value = $entry->values()->sole();

    expect($value->value)->toBe($storedValue)
        ->and($value->measurement_type_id)->toBe($weightType->id)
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

    $weightType = weighInWeightTypeFor($user);

    $response = $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'values' => [$weightType->id => $input],
    ]);

    $response
        ->assertRedirect(route('dashboard', ['date' => '2026-12-09']))
        ->assertSessionHasNoErrors();

    $value = $user->measurementEntries()->sole()->values()->sole();

    expect($value->value)->toBe($storedValue);
})->with([
    'one decimal place' => ['154.3', '69.9893'],
    'safety boundary' => ['1102.3', '499.9949'],
]);

test('custom length values are stored as centimetres with four decimal places', function (UnitPreference $preference, string $input, string $storedValue) {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => $preference,
    ]);

    $waistType = MeasurementType::factory()->for($user)->named('Waist')->create();

    $response = $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'values' => [$waistType->id => $input],
    ]);

    $response
        ->assertRedirect(route('dashboard', ['date' => '2026-12-09']))
        ->assertSessionHasNoErrors();

    $value = $user->measurementEntries()->sole()->values()->sole();

    expect($value->value)->toBe($storedValue)
        ->and($value->measurement_type_id)->toBe($waistType->id);
})->with([
    'metric' => [UnitPreference::Metric, '82.5', '82.5000'],
    'imperial' => [UnitPreference::Imperial, '32.5', '82.5500'],
    'imperial safety boundary' => [UnitPreference::Imperial, '196.8', '499.8720'],
]);

test('measurement values can be recorded together or individually', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);

    $weightType = weighInWeightTypeFor($user);
    $waistType = MeasurementType::factory()->for($user)->named('Waist')->create();
    $hipsType = MeasurementType::factory()->for($user)->named('Hips')->create();

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'values' => [
            $weightType->id => '72.3',
            $waistType->id => '82.5',
            $hipsType->id => '',
        ],
    ])->assertSessionHasNoErrors();

    $entry = $user->measurementEntries()->sole();

    expect($entry->version)->toBe(1)
        ->and($entry->values()->count())->toBe(2);

    $this->assertDatabaseHas('measurement_values', [
        'measurement_entry_id' => $entry->id,
        'measurement_type_id' => $weightType->id,
        'value' => '72.3000',
    ]);

    $this->assertDatabaseHas('measurement_values', [
        'measurement_entry_id' => $entry->id,
        'measurement_type_id' => $waistType->id,
        'value' => '82.5000',
    ]);

    $this->assertDatabaseMissing('measurement_values', [
        'measurement_entry_id' => $entry->id,
        'measurement_type_id' => $hipsType->id,
    ]);
});

test('weight validation rejects invalid values without writing anything', function (UnitPreference $preference, string $weight, string $message) {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => $preference,
    ]);

    $weightType = weighInWeightTypeFor($user);

    $response = $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('measurements.store'), [
            'measurement_date' => '2026-12-09',
            'version' => 0,
            'values' => [$weightType->id => $weight],
        ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors(["values.{$weightType->id}" => $message]);

    $this->assertDatabaseCount('measurement_entries', 0);
    $this->assertDatabaseCount('measurement_values', 0);
})->with([
    'zero' => [UnitPreference::Metric, '0', 'Measurement must be greater than zero.'],
    'negative' => [UnitPreference::Metric, '-5', 'Measurement must be greater than zero.'],
    'two decimal places' => [UnitPreference::Metric, '72.35', 'Enter a value with at most one decimal place.'],
    'above the metric limit' => [UnitPreference::Metric, '500.1', 'Weight must be 500 kg or less.'],
    'above the imperial limit' => [UnitPreference::Imperial, '1102.4', 'Weight must be 1102.3 lb or less.'],
    'not a number' => [UnitPreference::Metric, 'heavy', 'Enter a number.'],
]);

test('custom length validation enforces the dimension limits', function (UnitPreference $preference, string $value, string $message) {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => $preference,
    ]);

    $waistType = MeasurementType::factory()->for($user)->named('Waist')->create();

    $response = $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('measurements.store'), [
            'measurement_date' => '2026-12-09',
            'version' => 0,
            'values' => [$waistType->id => $value],
        ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors(["values.{$waistType->id}" => $message]);

    $this->assertDatabaseCount('measurement_entries', 0);
    $this->assertDatabaseCount('measurement_values', 0);
})->with([
    'above the metric limit' => [UnitPreference::Metric, '500.1', 'Waist must be 500 cm or less.'],
    'above the imperial limit' => [UnitPreference::Imperial, '196.9', 'Waist must be 196.8 in or less.'],
]);

test('a new entry requires at least one measurement value', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);
    $weightType = weighInWeightTypeFor($user);

    $response = $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('measurements.store'), [
            'measurement_date' => '2026-12-09',
            'version' => 0,
            'values' => [$weightType->id => ''],
        ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors(['values' => 'Enter at least one measurement before saving.']);

    $this->assertDatabaseCount('measurement_entries', 0);
});

test('measurement type ids outside the users active catalog are rejected', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);
    $otherUser = User::factory()->create(['timezone' => 'UTC']);

    weighInWeightTypeFor($user);
    $otherWeightType = weighInWeightTypeFor($otherUser);
    $archivedType = MeasurementType::factory()->for($user)->named('Hips')->archived()->create();

    $this->actingAs($user)
        ->post(route('measurements.store'), [
            'measurement_date' => '2026-12-09',
            'version' => 0,
            'values' => [$otherWeightType->id => '72.3'],
        ])
        ->assertNotFound();

    $this->actingAs($user)
        ->post(route('measurements.store'), [
            'measurement_date' => '2026-12-09',
            'version' => 0,
            'values' => [$archivedType->id => '72.3'],
        ])
        ->assertNotFound();

    $this->assertDatabaseCount('measurement_entries', 0);
    $this->assertDatabaseCount('measurement_values', 0);
});

test('future measurement dates are rejected', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'Pacific/Auckland',
        'unit_preference' => UnitPreference::Metric,
    ]);
    $weightType = weighInWeightTypeFor($user);

    $response = $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('measurements.store'), [
            'measurement_date' => '2026-12-11',
            'version' => 0,
            'values' => [$weightType->id => '72.3'],
        ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors(['measurement_date' => 'Measurement date cannot be in the future.']);

    $this->assertDatabaseCount('measurement_entries', 0);
});

test('submitting measurements again for the same date updates the entry instead of duplicating it', function () {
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
        'values' => [$weightType->id => '71.2'],
    ]);

    $response
        ->assertRedirect(route('dashboard', ['date' => '2026-12-09']))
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

test('submitting one measurement leaves the other stored values unchanged', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);
    $weightType = weighInWeightTypeFor($user);
    $waistType = MeasurementType::factory()->for($user)->named('Waist')->create();

    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create();
    $weightValue = MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($weightType, 'measurementType')
        ->create(['value' => '70.0000']);
    $waistValue = MeasurementValue::factory()
        ->for($entry, 'entry')
        ->for($waistType, 'measurementType')
        ->create(['value' => '82.5000']);

    $this->travelTo('2026-12-09 11:00:00');

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 1,
        'values' => [$waistType->id => '83.1'],
    ])->assertSessionHasNoErrors();

    $entry->refresh();
    $weightValue->refresh();
    $waistValue->refresh();

    expect($entry->version)->toBe(2)
        ->and($weightValue->value)->toBe('70.0000')
        ->and($weightValue->updated_at->toDateTimeString())->toBe('2026-12-09 09:00:00')
        ->and($waistValue->value)->toBe('83.1000');
});

test('clearing a preloaded value leaves the stored value unchanged', function () {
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
        'values' => [$weightType->id => ''],
    ]);

    $response
        ->assertRedirect(route('dashboard', ['date' => '2026-12-09']))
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
        'values' => [$weightType->id => $weight],
    ]);

    $response
        ->assertRedirect(route('dashboard', ['date' => '2026-12-09']))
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

test('stale submissions are rejected and the current values are preserved', function (int $submittedVersion) {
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
        'values' => [$weightType->id => '99.9'],
    ]);

    $response
        ->assertRedirect(route('dashboard', ['date' => '2026-12-09']))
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
            ->where('types.0.value', '70.0')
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

test('submitting measurements only changes the authenticated users entry', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);
    $otherUser = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);

    $weightType = weighInWeightTypeFor($user);
    $otherWeightType = weighInWeightTypeFor($otherUser);

    $otherEntry = MeasurementEntry::factory()->for($otherUser)->onDate('2026-12-09')->create();
    $otherValue = MeasurementValue::factory()
        ->for($otherEntry, 'entry')
        ->for($otherWeightType, 'measurementType')
        ->create(['value' => '90.0000']);

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 0,
        'values' => [$weightType->id => '72.3'],
    ])->assertRedirect(route('dashboard', ['date' => '2026-12-09']));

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

test('users can backfill a past date and view that date on the dashboard', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);
    $weightType = weighInWeightTypeFor($user);

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-01',
        'version' => 0,
        'values' => [$weightType->id => '80.5'],
    ])->assertRedirect(route('dashboard', ['date' => '2026-12-01']))
        ->assertSessionHasNoErrors();

    $entry = $user->measurementEntries()->sole();

    expect($entry->measurement_date->toDateString())->toBe('2026-12-01')
        ->and($entry->timezone)->toBe('UTC')
        ->and($entry->created_at->toDateTimeString())->toBe('2026-12-09 09:00:00')
        ->and($entry->values()->sole()->value)->toBe('80.5000');

    $this->actingAs($user)->get(route('dashboard', ['date' => '2026-12-01']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('today', '2026-12-09')
            ->where('selectedDate', '2026-12-01')
            ->where('entry.measurement_date', '2026-12-01')
            ->where('entry.version', 1)
            ->where('types.0.value', '80.5')
        );
});

test('navigating dates does not move or merge entries', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);
    $weightType = weighInWeightTypeFor($user);

    $decFirst = MeasurementEntry::factory()->for($user)->onDate('2026-12-01')->create(['timezone' => 'UTC']);
    MeasurementValue::factory()->for($decFirst, 'entry')->for($weightType, 'measurementType')->create(['value' => '80.0000']);

    $decSecond = MeasurementEntry::factory()->for($user)->onDate('2026-12-02')->create(['timezone' => 'UTC']);
    MeasurementValue::factory()->for($decSecond, 'entry')->for($weightType, 'measurementType')->create(['value' => '81.0000']);

    $this->actingAs($user)->get(route('dashboard', ['date' => '2026-12-02']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedDate', '2026-12-02')
            ->where('entry.measurement_date', '2026-12-02')
            ->where('types.0.value', '81.0')
        );

    $this->actingAs($user)->get(route('dashboard', ['date' => '2026-12-01']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedDate', '2026-12-01')
            ->where('entry.measurement_date', '2026-12-01')
            ->where('types.0.value', '80.0')
        );

    expect($user->measurementEntries()->count())->toBe(2);
    $this->assertDatabaseHas('measurement_values', ['measurement_entry_id' => $decFirst->id, 'value' => '80.0000']);
    $this->assertDatabaseHas('measurement_values', ['measurement_entry_id' => $decSecond->id, 'value' => '81.0000']);
});

test('dashboard rejects future selected dates', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'Pacific/Auckland']);

    $this->actingAs($user)
        ->get(route('dashboard', ['date' => '2026-12-11']))
        ->assertSessionHasErrors(['date' => 'Measurement date cannot be in the future.']);
});

test('changing timezone does not reinterpret an existing measurement date', function () {
    $this->travelTo('2026-12-09 23:30:00');

    $user = User::factory()->create([
        'timezone' => 'Pacific/Auckland',
        'unit_preference' => UnitPreference::Metric,
    ]);
    $weightType = weighInWeightTypeFor($user);

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-10',
        'version' => 0,
        'values' => [$weightType->id => '70.0'],
    ])->assertSessionHasNoErrors();

    $entry = $user->measurementEntries()->sole();

    $user->update(['timezone' => 'UTC']);
    $user->refresh();

    expect($entry->fresh()->measurement_date->toDateString())->toBe('2026-12-10')
        ->and($entry->fresh()->timezone)->toBe('Pacific/Auckland');

    $this->actingAs($user)
        ->get(route('dashboard', ['date' => '2026-12-10']))
        ->assertSessionHasErrors(['date' => 'Measurement date cannot be in the future.']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('today', '2026-12-09')
            ->where('selectedDate', '2026-12-09')
            ->where('entry.measurement_date', '2026-12-09')
            ->where('types.0.value', null)
        );

    $this->assertDatabaseHas('measurement_entries', [
        'id' => $entry->id,
        'measurement_date' => '2026-12-10',
        'timezone' => 'Pacific/Auckland',
    ]);
});

test('a user can delete a single measurement value from a day', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC', 'unit_preference' => UnitPreference::Metric]);
    $weightType = weighInWeightTypeFor($user);
    $waistType = MeasurementType::factory()->for($user)->named('Waist')->create();

    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-08')->create(['version' => 2]);
    MeasurementValue::factory()->for($entry, 'entry')->for($weightType, 'measurementType')->create(['value' => '70.0000']);
    $waistValue = MeasurementValue::factory()->for($entry, 'entry')->for($waistType, 'measurementType')->create(['value' => '80.0000']);

    $response = $this->actingAs($user)->delete(route('measurements.values.destroy', $waistType), [
        'measurement_date' => '2026-12-08',
        'version' => 2,
    ]);

    $response
        ->assertRedirect(route('dashboard', ['date' => '2026-12-08']))
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Measurement value deleted.',
        ]);

    $this->assertModelMissing($waistValue);
    $this->assertDatabaseHas('measurement_values', [
        'measurement_entry_id' => $entry->id,
        'measurement_type_id' => $weightType->id,
    ]);
    expect($entry->fresh()->version)->toBe(3);
});

test('deleting the final value removes the empty day entry', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);
    $weightType = weighInWeightTypeFor($user);
    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-08')->create(['version' => 1]);
    MeasurementValue::factory()->for($entry, 'entry')->for($weightType, 'measurementType')->create(['value' => '70.0000']);

    $this->actingAs($user)->delete(route('measurements.values.destroy', $weightType), [
        'measurement_date' => '2026-12-08',
        'version' => 1,
    ])->assertRedirect(route('dashboard', ['date' => '2026-12-08']));

    $this->assertModelMissing($entry);
    $this->assertDatabaseCount('measurement_values', 0);
});

test('a user can delete a whole measurement day', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);
    $weightType = weighInWeightTypeFor($user);
    $waistType = MeasurementType::factory()->for($user)->named('Waist')->create();
    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-08')->create(['version' => 3]);

    MeasurementValue::factory()->for($entry, 'entry')->for($weightType, 'measurementType')->create(['value' => '70.0000']);
    MeasurementValue::factory()->for($entry, 'entry')->for($waistType, 'measurementType')->create(['value' => '80.0000']);

    $this->actingAs($user)->delete(route('measurements.entries.destroy'), [
        'measurement_date' => '2026-12-08',
        'version' => 3,
    ])->assertRedirect(route('dashboard', ['date' => '2026-12-08']))
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Measurement day deleted.',
        ]);

    $this->assertModelMissing($entry);
    $this->assertDatabaseCount('measurement_values', 0);
});

test('deleting a measurement value requires the current version', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);
    $weightType = weighInWeightTypeFor($user);
    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-08')->create(['version' => 2]);
    $value = MeasurementValue::factory()->for($entry, 'entry')->for($weightType, 'measurementType')->create(['value' => '70.0000']);

    $this->actingAs($user)->delete(route('measurements.values.destroy', $weightType), [
        'measurement_date' => '2026-12-08',
        'version' => 1,
    ])->assertRedirect(route('dashboard', ['date' => '2026-12-08']))
        ->assertSessionHasErrors(['measurement']);

    expect($value->fresh())->not->toBeNull()
        ->and($entry->fresh()->version)->toBe(2);
});

test('users cannot delete another users measurement value', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);
    $otherUser = User::factory()->create(['timezone' => 'UTC']);
    $otherType = weighInWeightTypeFor($otherUser);
    $entry = MeasurementEntry::factory()->for($otherUser)->onDate('2026-12-08')->create(['version' => 1]);
    $value = MeasurementValue::factory()->for($entry, 'entry')->for($otherType, 'measurementType')->create(['value' => '90.0000']);

    $this->actingAs($user)->delete(route('measurements.values.destroy', $otherType), [
        'measurement_date' => '2026-12-08',
        'version' => 1,
    ])->assertNotFound();

    expect($value->fresh())->not->toBeNull();
});

test('dashboard preloads archived measurement values for the selected date', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC', 'unit_preference' => UnitPreference::Metric]);
    $weightType = weighInWeightTypeFor($user);
    $archivedType = MeasurementType::factory()->for($user)->named('Hips')->archived()->create();

    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-08')->create(['version' => 1]);
    MeasurementValue::factory()->for($entry, 'entry')->for($weightType, 'measurementType')->create(['value' => '70.0000']);
    MeasurementValue::factory()->for($entry, 'entry')->for($archivedType, 'measurementType')->create(['value' => '95.0000']);

    $this->actingAs($user)->get(route('dashboard', ['date' => '2026-12-08']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('types', 2)
            ->where('types.1.name', 'Hips')
            ->where('types.1.is_archived', true)
            ->where('types.1.value', '95.0')
        );
});

test('archived measurement types cannot be written for dates without an existing value', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC', 'unit_preference' => UnitPreference::Metric]);
    weighInWeightTypeFor($user);
    $archivedType = MeasurementType::factory()->for($user)->named('Hips')->archived()->create();

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-08',
        'version' => 0,
        'values' => [$archivedType->id => '95.0'],
    ])->assertNotFound();

    $this->assertDatabaseCount('measurement_entries', 0);
});

test('a failed multi-value save rolls back the whole day write', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create([
        'timezone' => 'UTC',
        'unit_preference' => UnitPreference::Metric,
    ]);
    $weightType = weighInWeightTypeFor($user);
    $waistType = MeasurementType::factory()->for($user)->named('Waist')->create();

    MeasurementValue::creating(function (MeasurementValue $value) use ($waistType): void {
        if ($value->measurement_type_id === $waistType->id) {
            throw new RuntimeException('Simulated write failure.');
        }
    });

    expect(fn () => $this->actingAs($user)
        ->withoutExceptionHandling()
        ->post(route('measurements.store'), [
            'measurement_date' => '2026-12-09',
            'version' => 0,
            'values' => [
                $weightType->id => '70.0',
                $waistType->id => '80.0',
            ],
        ]))->toThrow(RuntimeException::class, 'Simulated write failure.');

    $this->assertDatabaseCount('measurement_entries', 0);
    $this->assertDatabaseCount('measurement_values', 0);
});
