<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests see the landing page', function () {
    $response = $this->get(route('home'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Welcome')
    );
});

test('authenticated users are directed from the landing page into the app', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('home'));

    $response->assertRedirect(route('dashboard'));
});
