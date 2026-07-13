<?php

use App\Models\User;

test('petugas cannot access reports module', function () {
    $petugas = User::factory()->create(['role' => User::ROLE_STAFF]);

    $this->actingAs($petugas)
        ->get(route('reports.index'))
        ->assertForbidden();
});

test('manager cannot access stock transaction module', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);

    $this->actingAs($manager)
        ->get(route('transactions.index'))
        ->assertForbidden();
});
