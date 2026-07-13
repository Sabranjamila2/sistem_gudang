<?php

use App\Models\Barang;
use App\Models\JadwalCatering;
use App\Models\JadwalCateringBahan;
use App\Models\JadwalCateringMenu;
use App\Models\Menu;
use App\Models\MenuBahan;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\Http;

function createDraftCateringSchedule(): JadwalCatering
{
    return JadwalCatering::create([
        'tanggal' => now()->addDay()->toDateString(),
        'sesi' => 'Siang',
        'lokasi_pengiriman' => 'Ruang Meeting Utama',
        'status' => JadwalCatering::STATUS_DRAFT,
        'porsi' => 50,
        'catatan' => 'Rapat internal',
    ]);
}

test('adding menu to schedule copies template ingredients based on pax multiplier', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-CAT-001',
        'nama_barang' => 'Ayam Fillet',
        'kategori' => 'Protein',
        'stok' => 20,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ayam Bakar',
        'kategori' => 'Nasi Box',
        'base_pax' => 25,
    ]);
    MenuBahan::create([
        'menu_id' => $menu->id,
        'barang_id' => $barang->id,
        'qty' => 3,
        'satuan' => 'Kg',
    ]);
    $jadwal = createDraftCateringSchedule();

    $response = $this->actingAs($admin)->post(route('jadwal-catering.menus.store', $jadwal), [
        'menu_id' => $menu->id,
        'jumlah_pax' => 50,
    ]);

    $response->assertRedirect(route('jadwal-catering.show', $jadwal));

    $jadwalMenu = JadwalCateringMenu::first();
    $this->assertDatabaseHas('jadwal_catering_bahan', [
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 6,
        'satuan' => 'Kg',
    ]);
});

test('creating schedule can directly attach selected existing menus using total pax catering', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-CAT-001A',
        'nama_barang' => 'Telur',
        'kategori' => 'Protein',
        'stok' => 100,
        'min_stock' => 5,
        'satuan' => 'Butir',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Telur Balado',
        'kategori' => 'Lauk',
        'base_pax' => 10,
    ]);
    MenuBahan::create([
        'menu_id' => $menu->id,
        'barang_id' => $barang->id,
        'qty' => 10,
        'satuan' => 'Butir',
    ]);

    $response = $this->actingAs($admin)->post(route('jadwal-catering.store'), [
        'tanggal' => now()->addDays(3)->toDateString(),
        'sesi' => 'Siang',
        'lokasi_pengiriman' => 'Ruang Rapat',
        'porsi' => 20,
        'menu_ids' => [$menu->id],
    ]);

    $jadwal = JadwalCatering::latest('id')->first();

    $response->assertRedirect(route('jadwal-catering.show', $jadwal));
    $this->assertDatabaseHas('jadwal_catering_menus', [
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 20,
    ]);

    $jadwalMenu = JadwalCateringMenu::where('jadwal_catering_id', $jadwal->id)->where('menu_id', $menu->id)->firstOrFail();
    $this->assertDatabaseHas('jadwal_catering_bahan', [
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 20,
        'satuan' => 'Butir',
    ]);
});

test('admin can submit draft catering schedule for approval', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-CAT-001B',
        'nama_barang' => 'Cabai Merah',
        'kategori' => 'Bumbu',
        'stok' => 15,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ayam Rica',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = createDraftCateringSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 4,
        'satuan' => 'Kg',
    ]);

    $response = $this->actingAs($admin)->post(route('jadwal-catering.submit', $jadwal));

    $response->assertRedirect(route('jadwal-catering.estimasi', $jadwal));
    expect($jadwal->fresh()->status)->toBe(JadwalCatering::STATUS_PENDING_APPROVAL);
});

test('pending approval schedule shows checklist on estimasi page', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-CAT-001BA',
        'nama_barang' => 'Bawang Merah',
        'kategori' => 'Bumbu',
        'stok' => 10,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ayam Kecap',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = createDraftCateringSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 3,
        'satuan' => 'Kg',
    ]);

    $this->actingAs($admin)->post(route('jadwal-catering.submit', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $response = $this->actingAs($admin)->get(route('jadwal-catering.estimasi', $jadwal));

    $response->assertOk();
    $response->assertSee('Checklist Approval Bahan');
    $response->assertSee('Simpan Approval');
});

test('admin can approve catering ingredients before confirmation', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barangUtama = Barang::create([
        'kode_barang' => 'BRG-CAT-001C',
        'nama_barang' => 'Ayam Fillet',
        'kategori' => 'Protein',
        'stok' => 20,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $barangOpsional = Barang::create([
        'kode_barang' => 'BRG-CAT-001D',
        'nama_barang' => 'Sambal Sachet',
        'kategori' => 'Pelengkap',
        'stok' => 50,
        'min_stock' => 5,
        'satuan' => 'Pcs',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ayam Geprek',
        'kategori' => 'Nasi Box',
        'base_pax' => 25,
    ]);
    $jadwal = createDraftCateringSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 50,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barangUtama->id,
        'qty_estimasi' => 6,
        'satuan' => 'Kg',
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barangOpsional->id,
        'qty_estimasi' => 20,
        'satuan' => 'Pcs',
    ]);

    $this->actingAs($admin)->post(route('jadwal-catering.submit', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $response = $this->actingAs($admin)->post(route('jadwal-catering.approve', $jadwal), [
        'approved_material_keys' => ['barang:'.$barangUtama->id],
    ]);

    $response->assertRedirect(route('jadwal-catering.show', $jadwal));
    expect($jadwal->fresh()->status)->toBe(JadwalCatering::STATUS_APPROVED);
    $this->assertDatabaseHas('jadwal_catering_bahan', [
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barangUtama->id,
        'is_approved' => true,
    ]);
    $this->assertDatabaseHas('jadwal_catering_bahan', [
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barangOpsional->id,
        'is_approved' => false,
    ]);
});

test('admin can confirm approved catering schedule and reduce stock automatically', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-CAT-002',
        'nama_barang' => 'Ayam Fillet',
        'kategori' => 'Protein',
        'stok' => 20,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ayam Bakar',
        'kategori' => 'Nasi Box',
        'base_pax' => 25,
    ]);
    $jadwal = createDraftCateringSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 50,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 6,
        'satuan' => 'Kg',
    ]);

    $this->actingAs($admin)->post(route('jadwal-catering.submit', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $this->actingAs($admin)->post(route('jadwal-catering.approve', $jadwal), [
        'approved_material_keys' => ['barang:'.$barang->id],
    ])->assertRedirect(route('jadwal-catering.show', $jadwal));

    $response = $this->actingAs($admin)->post(route('jadwal-catering.confirm', $jadwal));

    $response->assertRedirect(route('jadwal-catering.estimasi', $jadwal));
    expect($jadwal->fresh()->status)->toBe(JadwalCatering::STATUS_CONFIRMED);
    expect($barang->fresh()->stok)->toBe(14);
    $this->assertDatabaseHas('stock_movements', [
        'barang_id' => $barang->id,
        'type' => 'out',
        'quantity' => 6,
        'before_stock' => 20,
        'after_stock' => 14,
        'reference' => 'Konfirmasi Catering #'.$jadwal->id,
    ]);
});

test('manager can confirm approved catering schedule and reduce stock automatically', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-CAT-002B',
        'nama_barang' => 'Daging Sapi',
        'kategori' => 'Protein',
        'stok' => 15,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Rendang',
        'kategori' => 'Lauk',
        'base_pax' => 15,
    ]);
    $jadwal = createDraftCateringSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 30,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 8,
        'satuan' => 'Kg',
    ]);

    $this->actingAs($manager)->post(route('jadwal-catering.submit', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $this->actingAs($manager)->post(route('jadwal-catering.approve', $jadwal), [
        'approved_material_keys' => ['barang:'.$barang->id],
    ])->assertRedirect(route('jadwal-catering.show', $jadwal));

    $response = $this->actingAs($manager)->post(route('jadwal-catering.confirm', $jadwal));

    $response->assertRedirect(route('jadwal-catering.estimasi', $jadwal));
    expect($jadwal->fresh()->status)->toBe(JadwalCatering::STATUS_CONFIRMED);
    expect($barang->fresh()->stok)->toBe(7);
});

test('petugas can complete confirmed catering after qty realisasi is filled', function () {
    $petugas = User::factory()->create(['role' => User::ROLE_STAFF]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-CAT-003',
        'nama_barang' => 'Beras Premium',
        'kategori' => 'Karbohidrat',
        'stok' => 40,
        'min_stock' => 5,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Nasi Putih',
        'kategori' => 'Pelengkap',
        'base_pax' => 30,
    ]);
    $jadwal = JadwalCatering::create([
        'tanggal' => now()->addDays(2)->toDateString(),
        'sesi' => 'Pagi',
        'lokasi_pengiriman' => 'Gedung B',
        'status' => JadwalCatering::STATUS_CONFIRMED,
        'porsi' => 30,
    ]);
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 30,
    ]);
    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 5,
        'qty_realisasi' => 5,
        'satuan' => 'Kg',
    ]);

    $response = $this->actingAs($petugas)->post(route('jadwal-catering.complete', $jadwal));

    $response->assertRedirect(route('jadwal-catering.show', $jadwal));
    expect($jadwal->fresh()->status)->toBe(JadwalCatering::STATUS_DONE);
});

test('completing catering returns leftover stock when realisasi is lower than estimasi', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $petugas = User::factory()->create(['role' => User::ROLE_STAFF]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-CAT-003A',
        'nama_barang' => 'Beras Merah',
        'kategori' => 'Karbohidrat',
        'stok' => 20,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Nasi Merah',
        'kategori' => 'Pelengkap',
        'base_pax' => 20,
    ]);
    $jadwal = createDraftCateringSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);
    $bahan = JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 6,
        'satuan' => 'Kg',
    ]);

    $this->actingAs($admin)->post(route('jadwal-catering.submit', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $this->actingAs($admin)->post(route('jadwal-catering.approve', $jadwal), [
        'approved_material_keys' => ['barang:'.$barang->id],
    ])->assertRedirect(route('jadwal-catering.show', $jadwal));

    $this->actingAs($admin)->post(route('jadwal-catering.confirm', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $this->actingAs($petugas)->put(route('jadwal-catering.bahan.update', [$jadwal, $jadwalMenu, $bahan]), [
        'qty_realisasi' => 4,
        'catatan' => 'Pemakaian aktual lebih rendah',
    ])->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $response = $this->actingAs($petugas)->post(route('jadwal-catering.complete', $jadwal));

    $response->assertRedirect(route('jadwal-catering.show', $jadwal));
    expect($jadwal->fresh()->status)->toBe(JadwalCatering::STATUS_DONE);
    expect($barang->fresh()->stok)->toBe(16);
    $this->assertDatabaseHas('stock_movements', [
        'barang_id' => $barang->id,
        'type' => 'adjustment',
        'quantity' => 2,
        'before_stock' => 14,
        'after_stock' => 16,
        'reference' => 'Penyesuaian Catering #'.$jadwal->id,
    ]);
});

test('completing catering takes additional stock when realisasi is higher than estimasi', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $petugas = User::factory()->create(['role' => User::ROLE_STAFF]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-CAT-003B',
        'nama_barang' => 'Dada Ayam',
        'kategori' => 'Protein',
        'stok' => 20,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ayam Goreng',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = createDraftCateringSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);
    $bahan = JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 6,
        'satuan' => 'Kg',
    ]);

    $this->actingAs($admin)->post(route('jadwal-catering.submit', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $this->actingAs($admin)->post(route('jadwal-catering.approve', $jadwal), [
        'approved_material_keys' => ['barang:'.$barang->id],
    ])->assertRedirect(route('jadwal-catering.show', $jadwal));

    $this->actingAs($admin)->post(route('jadwal-catering.confirm', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $this->actingAs($petugas)->put(route('jadwal-catering.bahan.update', [$jadwal, $jadwalMenu, $bahan]), [
        'qty_realisasi' => 8,
        'catatan' => 'Pemakaian aktual lebih tinggi',
    ])->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $response = $this->actingAs($petugas)->post(route('jadwal-catering.complete', $jadwal));

    $response->assertRedirect(route('jadwal-catering.show', $jadwal));
    expect($jadwal->fresh()->status)->toBe(JadwalCatering::STATUS_DONE);
    expect($barang->fresh()->stok)->toBe(12);
    $this->assertDatabaseHas('stock_movements', [
        'barang_id' => $barang->id,
        'type' => 'adjustment',
        'quantity' => 2,
        'before_stock' => 14,
        'after_stock' => 12,
        'reference' => 'Penyesuaian Catering #'.$jadwal->id,
    ]);
});

test('completing catering is blocked when additional stock for adjustment is not enough', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $petugas = User::factory()->create(['role' => User::ROLE_STAFF]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-CAT-003C',
        'nama_barang' => 'Ikan Fillet',
        'kategori' => 'Protein',
        'stok' => 8,
        'min_stock' => 1,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ikan Asam Manis',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = createDraftCateringSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);
    $bahan = JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 6,
        'satuan' => 'Kg',
    ]);

    $this->actingAs($admin)->post(route('jadwal-catering.submit', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $this->actingAs($admin)->post(route('jadwal-catering.approve', $jadwal), [
        'approved_material_keys' => ['barang:'.$barang->id],
    ])->assertRedirect(route('jadwal-catering.show', $jadwal));

    $this->actingAs($admin)->post(route('jadwal-catering.confirm', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $this->actingAs($petugas)->put(route('jadwal-catering.bahan.update', [$jadwal, $jadwalMenu, $bahan]), [
        'qty_realisasi' => 9,
        'catatan' => 'Pemakaian aktual melebihi estimasi',
    ])->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $response = $this->from(route('jadwal-catering.estimasi', $jadwal))
        ->actingAs($petugas)
        ->post(route('jadwal-catering.complete', $jadwal));

    $response->assertRedirect(route('jadwal-catering.estimasi', $jadwal));
    $response->assertSessionHasErrors('jadwal');
    expect($jadwal->fresh()->status)->toBe(JadwalCatering::STATUS_CONFIRMED);
    expect($barang->fresh()->stok)->toBe(2);
});

test('done catering schedule can no longer open the realisasi form', function () {
    $petugas = User::factory()->create(['role' => User::ROLE_STAFF]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-CAT-003D',
        'nama_barang' => 'Kentang',
        'kategori' => 'Sayur',
        'stok' => 30,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Kentang Balado',
        'kategori' => 'Lauk',
        'base_pax' => 25,
    ]);
    $jadwal = JadwalCatering::create([
        'tanggal' => now()->addDays(2)->toDateString(),
        'sesi' => 'Pagi',
        'lokasi_pengiriman' => 'Gedung C',
        'status' => JadwalCatering::STATUS_DONE,
        'porsi' => 25,
    ]);
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 25,
    ]);
    $bahan = JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 4,
        'qty_realisasi' => 4,
        'satuan' => 'Kg',
    ]);

    $this->actingAs($petugas)
        ->get(route('jadwal-catering.bahan.edit', [$jadwal, $jadwalMenu, $bahan]))
        ->assertStatus(422);
});

test('manager cannot access catering material estimate form', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $menu = Menu::create([
        'nama_menu' => 'Snack Box',
        'kategori' => 'Snack',
        'base_pax' => 20,
    ]);
    $jadwal = createDraftCateringSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 20,
    ]);

    $this->actingAs($manager)
        ->get(route('jadwal-catering.bahan.create', [$jadwal, $jadwalMenu]))
        ->assertForbidden();
});
