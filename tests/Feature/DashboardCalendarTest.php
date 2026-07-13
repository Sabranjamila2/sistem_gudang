<?php

use App\Models\Barang;
use App\Models\JadwalCatering;
use App\Models\JadwalCateringBahan;
use App\Models\JadwalCateringMenu;
use App\Models\Menu;
use App\Models\User;

test('dashboard shows reservation calendar and catering schedule markers', function () {
    $user = User::factory()->create();

    $menu = Menu::create([
        'nama_menu' => 'Nasi Box Rapat',
        'kategori' => 'Nasi Box',
        'base_pax' => 20,
    ]);

    $jadwal = JadwalCatering::create([
        'tanggal' => now()->addDays(1)->toDateString(),
        'sesi' => 'Siang',
        'porsi' => 40,
    ]);

    JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('Kalender Reservasi');
    $response->assertSee('Reservasi Terdekat');
    $response->assertSee('Nasi Box Rapat');
});

test('dashboard shows pending approval summary for admin', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    JadwalCatering::create([
        'tanggal' => now()->addDays(2)->toDateString(),
        'sesi' => 'Pagi',
        'porsi' => 25,
        'status' => JadwalCatering::STATUS_PENDING_APPROVAL,
    ]);

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('Menunggu Approval');
    $response->assertSee('Jadwal siap direview');
});

test('dashboard sums catering material usage into out charts and daily totals', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-DSH-001',
        'nama_barang' => 'Beras Catering',
        'kategori' => 'Karbohidrat',
        'stok' => 20,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Nasi Putih',
        'kategori' => 'Pelengkap',
        'base_pax' => 30,
    ]);
    $jadwal = JadwalCatering::create([
        'tanggal' => now()->addDay()->toDateString(),
        'sesi' => 'Siang',
        'porsi' => 30,
        'status' => JadwalCatering::STATUS_DRAFT,
    ]);
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 30,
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
    $this->actingAs($admin)->post(route('jadwal-catering.confirm', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertOk();
    expect($response->viewData('outToday'))->toBe(6);
    expect(last($response->viewData('chartOut')))->toBe(6);
});
