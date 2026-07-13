<?php

use App\Models\User;

test('authenticated pages are sent with no-cache headers', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    expect($response->headers->get('Pragma'))->toBe('no-cache');
});

test('logout response is sent with no-cache headers', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('login'));
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});
