<?php

use App\Models\User;

test('admin can create user from management panel', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $response = $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Petugas Baru',
        'email' => 'petugas.baru@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => User::ROLE_STAFF,
    ]);

    $response->assertRedirect(route('users.index'));
    $this->assertDatabaseHas('users', [
        'email' => 'petugas.baru@example.com',
        'role' => User::ROLE_STAFF,
    ]);
});

test('manager can only create petugas from management panel', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);

    $response = $this->actingAs($manager)->post(route('users.store'), [
        'name' => 'Admin Ilegal',
        'email' => 'admin.ilegal@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => User::ROLE_ADMIN,
    ]);

    $response->assertSessionHasErrors('role');
    $this->assertDatabaseMissing('users', [
        'email' => 'admin.ilegal@example.com',
    ]);
});

test('manager cannot edit admin account from user management', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->actingAs($manager)
        ->get(route('users.edit', $admin))
        ->assertForbidden();
});
