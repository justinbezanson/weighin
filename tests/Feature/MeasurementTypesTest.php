<?php

use App\Models\MeasurementEntry;
use App\Models\MeasurementType;
use App\Models\MeasurementValue;
use App\Models\User;
use App\UnitPreference;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page from the measurements page', function () {
    $this->get(route('measurements.index'))->assertRedirect(route('login'));
});

test('users with incomplete setup are redirected to setup from the measurements page', function () {
    $user = User::factory()->withoutSetup()->create();

    $this->actingAs($user)
        ->get(route('measurements.index'))
        ->assertRedirect(route('setup.edit'));
});

test('the measurements page lists active and archived types separately', function () {
    $user = User::factory()->create(['unit_preference' => UnitPreference::Imperial]);
    $weight = MeasurementType::factory()->for($user)->weight()->create();
    $waist = MeasurementType::factory()->for($user)->named('Waist')->create();
    $hips = MeasurementType::factory()->for($user)->named('Hips')->archived()->create();

    MeasurementValue::factory()
        ->for(MeasurementEntry::factory()->for($user)->onDate('2026-12-09'), 'entry')
        ->for($hips, 'measurementType')
        ->create(['value' => '95.0000']);

    $this->actingAs($user)
        ->get(route('measurements.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Measurements')
            ->has('types', 3)
            ->where('types.0.id', $weight->id)
            ->where('types.0.is_builtin', true)
            ->where('types.0.is_archived', false)
            ->where('types.0.unit', 'lb')
            ->where('types.1.id', $waist->id)
            ->where('types.1.is_archived', false)
            ->where('types.1.has_values', false)
            ->where('types.1.unit', 'in')
            ->where('types.2.id', $hips->id)
            ->where('types.2.is_archived', true)
            ->where('types.2.has_values', true)
        );
});

test('a user can rename a custom measurement type without changing its values', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);
    $type = MeasurementType::factory()->for($user)->named('Waist')->create();
    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create();
    $value = MeasurementValue::factory()->for($entry, 'entry')->for($type, 'measurementType')->create([
        'value' => '80.0000',
    ]);

    $response = $this->actingAs($user)->patch(route('measurements.types.update', $type), [
        'name' => '  Belly  ',
    ]);

    $response
        ->assertRedirect(route('measurements.index'))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Measurement renamed.',
        ]);

    $type->refresh();
    $value->refresh();

    expect($type->name)->toBe('Belly')
        ->and($type->normalized_name)->toBe('belly')
        ->and($value->value)->toBe('80.0000')
        ->and($value->measurement_type_id)->toBe($type->id)
        ->and($entry->fresh()->measurement_date->toDateString())->toBe('2026-12-09');
});

test('renaming validates trimmed case-insensitive uniqueness', function () {
    $user = User::factory()->create();
    $waist = MeasurementType::factory()->for($user)->named('Waist')->create();
    MeasurementType::factory()->for($user)->named('Hips')->create();

    $response = $this->from(route('measurements.index'))->actingAs($user)->patch(route('measurements.types.update', $waist), [
        'name' => '  hips  ',
    ]);

    $response
        ->assertRedirect(route('measurements.index'))
        ->assertSessionHasErrors(['name' => 'You already have a measurement named Hips.']);

    expect($waist->fresh()->name)->toBe('Waist');
});

test('a user can archive and restore a custom measurement type', function () {
    $user = User::factory()->create();
    $type = MeasurementType::factory()->for($user)->named('Waist')->create();

    $this->actingAs($user)
        ->post(route('measurements.types.archive', $type))
        ->assertRedirect(route('measurements.index'))
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Measurement archived.',
        ]);

    expect($type->fresh()->archived_at)->not->toBeNull();

    $this->actingAs($user)
        ->post(route('measurements.types.restore', $type))
        ->assertRedirect(route('measurements.index'))
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Measurement restored.',
        ]);

    expect($type->fresh()->archived_at)->toBeNull();
});

test('an archived measurement type can be used to edit or delete an existing value but cannot be added to a new date', function () {
    $this->travelTo('2026-12-09 09:00:00');

    $user = User::factory()->create(['timezone' => 'UTC']);
    $weight = MeasurementType::factory()->for($user)->weight()->create();
    $archived = MeasurementType::factory()->for($user)->named('Hips')->archived()->create();

    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create(['version' => 1]);
    MeasurementValue::factory()->for($entry, 'entry')->for($weight, 'measurementType')->create(['value' => '70.0000']);
    MeasurementValue::factory()->for($entry, 'entry')->for($archived, 'measurementType')->create(['value' => '95.0000']);

    $this->actingAs($user)->get(route('dashboard', ['date' => '2026-12-09']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('types', 2)
            ->where('types.1.id', $archived->id)
            ->where('types.1.is_archived', true)
            ->where('types.1.value', '95.0')
        );

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-09',
        'version' => 1,
        'values' => [$archived->id => '96.0'],
    ])->assertRedirect(route('dashboard', ['date' => '2026-12-09']))
        ->assertSessionHasNoErrors();

    expect($entry->fresh()->version)->toBe(2)
        ->and($entry->fresh()->values()->where('measurement_type_id', $archived->id)->sole()->value)->toBe('96.0000');

    $this->actingAs($user)->post(route('measurements.store'), [
        'measurement_date' => '2026-12-08',
        'version' => 0,
        'values' => [$archived->id => '96.0'],
    ])->assertNotFound();

    expect(MeasurementEntry::query()->whereDate('measurement_date', '2026-12-08')->count())->toBe(0);

    $this->actingAs($user)->delete(route('measurements.values.destroy', $archived), [
        'measurement_date' => '2026-12-09',
        'version' => 2,
    ])->assertRedirect(route('dashboard', ['date' => '2026-12-09']))
        ->assertSessionHasNoErrors();

    expect($entry->fresh()->values()->where('measurement_type_id', $archived->id)->exists())->toBeFalse()
        ->and($entry->fresh()->values()->where('measurement_type_id', $weight->id)->exists())->toBeTrue();
});

test('a custom measurement type with recorded values cannot be deleted', function () {
    $user = User::factory()->create();
    $type = MeasurementType::factory()->for($user)->named('Waist')->create();
    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create();
    MeasurementValue::factory()->for($entry, 'entry')->for($type, 'measurementType')->create(['value' => '80.0000']);

    $response = $this->from(route('measurements.index'))->actingAs($user)->delete(route('measurements.types.destroy', $type));

    $response
        ->assertRedirect(route('measurements.index'))
        ->assertSessionHasErrors(['measurementType']);

    expect(MeasurementType::query()->whereKey($type->id)->exists())->toBeTrue()
        ->and(MeasurementValue::query()->where('measurement_type_id', $type->id)->count())->toBe(1);
});

test('an unused custom measurement type can be deleted permanently', function () {
    $user = User::factory()->create();
    $type = MeasurementType::factory()->for($user)->named('Waist')->create();

    $this->actingAs($user)
        ->delete(route('measurements.types.destroy', $type))
        ->assertRedirect(route('measurements.index'))
        ->assertInertiaFlash('toast', [
            'type' => 'success',
            'message' => 'Measurement deleted.',
        ]);

    expect(MeasurementType::query()->whereKey($type->id)->exists())->toBeFalse();
});

test('a custom type that becomes unused after values are deleted can be deleted', function () {
    $user = User::factory()->create();
    $type = MeasurementType::factory()->for($user)->named('Waist')->create();
    $entry = MeasurementEntry::factory()->for($user)->onDate('2026-12-09')->create(['version' => 1]);
    MeasurementValue::factory()->for($entry, 'entry')->for($type, 'measurementType')->create(['value' => '80.0000']);

    $this->actingAs($user)->delete(route('measurements.values.destroy', $type), [
        'measurement_date' => '2026-12-09',
        'version' => 1,
    ])->assertRedirect(route('dashboard', ['date' => '2026-12-09']));

    $this->actingAs($user)
        ->delete(route('measurements.types.destroy', $type))
        ->assertRedirect(route('measurements.index'))
        ->assertSessionHasNoErrors();

    expect(MeasurementType::query()->whereKey($type->id)->exists())->toBeFalse();
});

test('users cannot manage another users measurement types through lifecycle routes', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $type = MeasurementType::factory()->for($otherUser)->named('Waist')->create();

    $this->actingAs($user)->patch(route('measurements.types.update', $type), ['name' => 'Belly'])->assertNotFound();
    $this->actingAs($user)->post(route('measurements.types.archive', $type))->assertNotFound();
    $this->actingAs($user)->post(route('measurements.types.restore', $type))->assertNotFound();
    $this->actingAs($user)->delete(route('measurements.types.destroy', $type))->assertNotFound();

    expect($type->fresh()->name)->toBe('Waist')
        ->and($type->fresh()->archived_at)->toBeNull();
});

test('the built-in weight type cannot be renamed archived restored or deleted', function () {
    $user = User::factory()->create();
    $weight = MeasurementType::factory()->for($user)->weight()->create();

    $this->actingAs($user)->patch(route('measurements.types.update', $weight), ['name' => 'Body Weight'])->assertForbidden();
    $this->actingAs($user)->post(route('measurements.types.archive', $weight))->assertForbidden();
    $this->actingAs($user)->post(route('measurements.types.restore', $weight))->assertForbidden();
    $this->actingAs($user)->delete(route('measurements.types.destroy', $weight))->assertForbidden();

    expect($weight->fresh()->name)->toBe('Weight')
        ->and($weight->fresh()->archived_at)->toBeNull()
        ->and($weight->fresh()->is_builtin)->toBeTrue();
});
