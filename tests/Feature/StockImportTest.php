<?php

use App\Models\Barang;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('item import updates barang by kode_barang', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $barangA = Barang::create([
        'kode_barang' => 'BRG-IMP-001',
        'nama_barang' => 'Gula',
        'kategori' => 'Bahan',
        'stok' => 3,
        'min_stock' => 1,
        'satuan' => 'Kg',
    ]);

    $barangB = Barang::create([
        'kode_barang' => 'BRG-IMP-002',
        'nama_barang' => 'Gula',
        'kategori' => 'Bahan',
        'stok' => 6,
        'min_stock' => 1,
        'satuan' => 'Kg',
    ]);

    $csv = implode("\n", [
        'kode_barang,name,current_stock',
        'BRG-IMP-002,Gula,15',
    ]);

    $file = UploadedFile::fake()->createWithContent('items.csv', $csv);

    $response = $this->actingAs($admin)->post(route('transactions.import.store'), [
        'file' => $file,
    ]);

    $response->assertSessionHasNoErrors();
    expect($barangA->fresh()->stok)->toBe(3);
    expect($barangB->fresh()->stok)->toBe(15);
    $this->assertDatabaseHas('stock_movements', [
        'barang_id' => $barangB->id,
        'type' => 'adjustment',
        'before_stock' => 6,
        'after_stock' => 15,
        'reference' => 'Import Excel',
    ]);
    expect(StockMovement::where('barang_id', $barangA->id)->count())->toBe(0);
});
