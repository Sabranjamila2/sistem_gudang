<?php

use App\Models\Barang;
use App\Models\StockMovement;
use App\Models\User;

function createBarang(array $attributes = []): Barang
{
    return Barang::create(array_merge([
        'kode_barang' => 'BRG-TEST-001',
        'nama_barang' => 'Barang Uji',
        'kategori' => 'Testing',
        'stok' => 10,
        'min_stock' => 2,
        'satuan' => 'Pcs',
    ], $attributes));
}

test('stock out cannot exceed available stock', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = createBarang();

    $response = $this->actingAs($admin)->post(route('transactions.store'), [
        'barang_id' => $barang->id,
        'type' => 'out',
        'quantity' => 11,
    ]);

    $response->assertSessionHasErrors('quantity');
    expect($barang->fresh()->stok)->toBe(10);
    expect(StockMovement::count())->toBe(0);
});

test('successful stock transaction creates stock movement', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = createBarang(['kode_barang' => 'BRG-TEST-002', 'stok' => 5]);

    $response = $this->actingAs($admin)->post(route('transactions.store'), [
        'barang_id' => $barang->id,
        'type' => 'in',
        'quantity' => 7,
        'reference' => 'PO-001',
    ]);

    $response->assertRedirect(route('transactions.index'));
    expect($barang->fresh()->stok)->toBe(12);
    $this->assertDatabaseHas('stock_movements', [
        'barang_id' => $barang->id,
        'type' => 'in',
        'quantity' => 7,
        'before_stock' => 5,
        'after_stock' => 12,
        'reference' => 'PO-001',
    ]);
});

test('stock in can update expiry date and custom incoming datetime', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = createBarang([
        'kode_barang' => 'BRG-TEST-002A',
        'stok' => 0,
        'expiry_date' => null,
    ]);

    $response = $this->actingAs($admin)->post(route('transactions.store'), [
        'barang_id' => $barang->id,
        'type' => 'in',
        'quantity' => 10,
        'occurred_at' => '2026-04-20 08:30:00',
        'expiry_date' => '2026-05-15',
        'reference' => 'PO-EXP-001',
    ]);

    $response->assertRedirect(route('transactions.index'));
    expect($barang->fresh()->expiry_date?->format('Y-m-d'))->toBe('2026-05-15');
    $this->assertDatabaseHas('stock_movements', [
        'barang_id' => $barang->id,
        'type' => 'in',
        'quantity' => 10,
        'reference' => 'PO-EXP-001',
        'occurred_at' => '2026-04-20 08:30:00',
    ]);

    $movement = StockMovement::where('barang_id', $barang->id)->latest('id')->first();

    expect($movement)->not->toBeNull();
    expect($movement->incomingExpiryDate()?->format('Y-m-d'))->toBe('2026-05-15');
    expect($movement->displayNotes())->toBeNull();
});

test('archiving barang does not remove stock movement history', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = createBarang(['kode_barang' => 'BRG-TEST-003']);

    $movement = StockMovement::create([
        'barang_id' => $barang->id,
        'type' => 'in',
        'quantity' => 10,
        'before_stock' => 0,
        'after_stock' => 10,
        'reference' => 'Saldo Awal',
        'occurred_at' => now(),
        'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->delete(route('barang.destroy', $barang));

    $response->assertRedirect(route('barang.index'));
    $this->assertSoftDeleted('barangs', ['id' => $barang->id]);
    $this->assertDatabaseHas('stock_movements', ['id' => $movement->id, 'barang_id' => $barang->id]);
    expect($movement->fresh()->barang)->not->toBeNull();
});

test('admin can delete stock transaction and restore stock', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = createBarang(['kode_barang' => 'BRG-TEST-004', 'stok' => 12]);
    $movement = StockMovement::create([
        'barang_id' => $barang->id,
        'type' => 'in',
        'quantity' => 7,
        'before_stock' => 5,
        'after_stock' => 12,
        'reference' => 'PO-DEL-001',
        'occurred_at' => now(),
        'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->delete(route('transactions.destroy', $movement));

    $response->assertRedirect(route('transactions.index'));
    expect($barang->fresh()->stok)->toBe(5);
    $this->assertDatabaseMissing('stock_movements', ['id' => $movement->id]);
});

test('petugas cannot delete stock transaction', function () {
    $petugas = User::factory()->create(['role' => User::ROLE_STAFF]);
    $barang = createBarang(['kode_barang' => 'BRG-TEST-005', 'stok' => 8]);
    $movement = StockMovement::create([
        'barang_id' => $barang->id,
        'type' => 'out',
        'quantity' => 2,
        'before_stock' => 10,
        'after_stock' => 8,
        'reference' => 'REQ-DEL-001',
        'occurred_at' => now(),
        'created_by' => $petugas->id,
    ]);

    $response = $this->actingAs($petugas)->delete(route('transactions.destroy', $movement));

    $response->assertForbidden();
    expect($barang->fresh()->stok)->toBe(8);
    $this->assertDatabaseHas('stock_movements', ['id' => $movement->id]);
});
