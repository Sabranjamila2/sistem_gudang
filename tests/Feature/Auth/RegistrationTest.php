<?php

use App\Models\User;

test('guest cannot access the public registration page', function () {
    $this->get('/register')->assertNotFound();
});

test('guest cannot submit public registration', function () {
    $response = $this->post('/register', [
        'name' => 'User Baru',
        'email' => 'baru@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertNotFound();
    expect(User::where('email', 'baru@example.com')->exists())->toBeFalse();
});
