<?php

use App\Models\Barang;
use App\Models\JadwalCatering;
use App\Models\JadwalCateringBahan;
use App\Models\JadwalCateringMenu;
use App\Models\Menu;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\StockMovement;
use App\Models\User;

function createPurchaseRequestDraftSchedule(array $attributes = []): JadwalCatering
{
    return JadwalCatering::create(array_merge([
        'tanggal' => now()->addDays(2)->toDateString(),
        'sesi' => 'Siang',
        'lokasi_pengiriman' => 'Aula Serbaguna',
        'status' => JadwalCatering::STATUS_DRAFT,
        'porsi' => 40,
        'catatan' => 'Acara internal',
    ], $attributes));
}

test('manager can create purchase request from draft catering shortage', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-PR-001',
        'nama_barang' => 'Telur Ayam',
        'kategori' => 'Protein',
        'stok' => 2,
        'min_stock' => 1,
        'satuan' => 'Butir',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Telur Dadar',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = createPurchaseRequestDraftSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 5,
        'satuan' => 'Butir',
    ]);

    $response = $this->actingAs($manager)->post(route('purchase-requests.store-from-catering', $jadwal), [
        'mode' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
    ]);

    $purchaseRequest = PurchaseRequest::first();

    $response->assertRedirect(route('purchase-requests.show', $purchaseRequest));
    expect($purchaseRequest)->not->toBeNull();
    expect($purchaseRequest->source_context)->toBe(PurchaseRequest::SOURCE_DRAFT_SHORTAGE);
    expect($purchaseRequest->requested_by)->toBe($manager->id);
    expect($purchaseRequest->total_items)->toBe(1);
    expect($purchaseRequest->total_shortage_qty)->toBe(3);
    expect($purchaseRequest->nomor_pr)->not->toBeNull();

    $this->assertDatabaseHas('purchase_request_items', [
        'purchase_request_id' => $purchaseRequest->id,
        'barang_id' => $barang->id,
        'qty_required' => 5,
        'qty_available' => 2,
        'qty_shortage' => 3,
        'qty_requested' => 3,
    ]);
});

test('purchase request can be created from confirmed adjustment shortage', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-PR-002',
        'nama_barang' => 'Ayam Potong',
        'kategori' => 'Protein',
        'stok' => 1,
        'min_stock' => 1,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ayam Rica',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = JadwalCatering::create([
        'tanggal' => now()->addDays(3)->toDateString(),
        'sesi' => 'Malam',
        'lokasi_pengiriman' => 'Ruang Direksi',
        'status' => JadwalCatering::STATUS_CONFIRMED,
        'porsi' => 40,
    ]);
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 6,
        'qty_realisasi' => 8,
        'satuan' => 'Kg',
    ]);

    $response = $this->actingAs($admin)->post(route('purchase-requests.store-from-catering', $jadwal), [
        'mode' => PurchaseRequest::SOURCE_ADJUSTMENT_SHORTAGE,
    ]);

    $purchaseRequest = PurchaseRequest::first();

    $response->assertRedirect(route('purchase-requests.show', $purchaseRequest));
    $this->assertDatabaseHas('purchase_requests', [
        'id' => $purchaseRequest->id,
        'source_context' => PurchaseRequest::SOURCE_ADJUSTMENT_SHORTAGE,
        'total_items' => 1,
        'total_shortage_qty' => 1,
    ]);
    $this->assertDatabaseHas('purchase_request_items', [
        'purchase_request_id' => $purchaseRequest->id,
        'barang_id' => $barang->id,
        'qty_required' => 2,
        'qty_available' => 1,
        'qty_shortage' => 1,
        'qty_requested' => 1,
    ]);
});

test('repeating purchase request creation for the same schedule opens the existing PR instead of creating a duplicate', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-PR-002A',
        'nama_barang' => 'Cabai Merah',
        'kategori' => 'Bumbu',
        'stok' => 1,
        'min_stock' => 1,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ayam Balado',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = createPurchaseRequestDraftSchedule();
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

    $firstResponse = $this->actingAs($manager)->post(route('purchase-requests.store-from-catering', $jadwal), [
        'mode' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
    ]);

    $purchaseRequest = PurchaseRequest::firstOrFail();

    $firstResponse->assertRedirect(route('purchase-requests.show', $purchaseRequest));

    $secondResponse = $this->actingAs($manager)->post(route('purchase-requests.store-from-catering', $jadwal), [
        'mode' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
    ]);

    $secondResponse->assertRedirect(route('purchase-requests.show', $purchaseRequest));
    $secondResponse->assertSessionHas('success');
    expect(PurchaseRequest::count())->toBe(1);
    expect(PurchaseRequestItem::count())->toBe(1);
});

test('cancelled purchase request does not block creating a replacement PR for the same schedule and source', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-PR-002D',
        'nama_barang' => 'Saus Sambal',
        'kategori' => 'Bumbu',
        'stok' => 1,
        'min_stock' => 1,
        'satuan' => 'Botol',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ayam Geprek',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = createPurchaseRequestDraftSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 3,
        'satuan' => 'Botol',
    ]);

    $cancelledPurchaseRequest = PurchaseRequest::create([
        'nomor_pr' => 'PR-TEST-CANCELLED-001',
        'jadwal_catering_id' => $jadwal->id,
        'requested_by' => $manager->id,
        'status' => PurchaseRequest::STATUS_CANCELLED,
        'source_context' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
        'judul' => 'PR Lama Dibatalkan',
        'needed_at' => $jadwal->tanggal,
        'total_items' => 1,
        'total_shortage_qty' => 2,
    ]);

    $response = $this->actingAs($manager)->post(route('purchase-requests.store-from-catering', $jadwal), [
        'mode' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
    ]);

    $replacementPurchaseRequest = PurchaseRequest::whereKeyNot($cancelledPurchaseRequest->id)->firstOrFail();

    $response->assertRedirect(route('purchase-requests.show', $replacementPurchaseRequest));
    expect(PurchaseRequest::count())->toBe(2);
    expect($replacementPurchaseRequest->status)->toBe(PurchaseRequest::STATUS_OPEN);
    expect($replacementPurchaseRequest->jadwal_catering_id)->toBe($jadwal->id);
    expect($replacementPurchaseRequest->source_context)->toBe(PurchaseRequest::SOURCE_DRAFT_SHORTAGE);
});

test('different catering schedules on the same day can each create their own purchase request', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $tanggalSama = now()->addDays(5)->toDateString();
    $barangA = Barang::create([
        'kode_barang' => 'BRG-PR-002B',
        'nama_barang' => 'Bawang Putih',
        'kategori' => 'Bumbu',
        'stok' => 1,
        'min_stock' => 1,
        'satuan' => 'Kg',
    ]);
    $barangB = Barang::create([
        'kode_barang' => 'BRG-PR-002C',
        'nama_barang' => 'Minyak Goreng',
        'kategori' => 'Bahan',
        'stok' => 2,
        'min_stock' => 1,
        'satuan' => 'Liter',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Paket Nasi Box',
        'kategori' => 'Nasi Box',
        'base_pax' => 20,
    ]);
    $jadwalA = createPurchaseRequestDraftSchedule([
        'tanggal' => $tanggalSama,
        'lokasi_pengiriman' => 'Gedung Utama',
        'catatan' => 'Ruang A',
    ]);
    $jadwalB = createPurchaseRequestDraftSchedule([
        'tanggal' => $tanggalSama,
        'lokasi_pengiriman' => 'Gedung Utama',
        'catatan' => 'Ruang B',
    ]);
    $jadwalMenuA = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwalA->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);
    $jadwalMenuB = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwalB->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenuA->id,
        'barang_id' => $barangA->id,
        'qty_estimasi' => 3,
        'satuan' => 'Kg',
    ]);
    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenuB->id,
        'barang_id' => $barangB->id,
        'qty_estimasi' => 5,
        'satuan' => 'Liter',
    ]);

    $responseA = $this->actingAs($manager)->post(route('purchase-requests.store-from-catering', $jadwalA), [
        'mode' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
    ]);
    $responseB = $this->actingAs($manager)->post(route('purchase-requests.store-from-catering', $jadwalB), [
        'mode' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
    ]);

    $purchaseRequestA = PurchaseRequest::where('jadwal_catering_id', $jadwalA->id)->firstOrFail();
    $purchaseRequestB = PurchaseRequest::where('jadwal_catering_id', $jadwalB->id)->firstOrFail();

    $responseA->assertRedirect(route('purchase-requests.show', $purchaseRequestA));
    $responseB->assertRedirect(route('purchase-requests.show', $purchaseRequestB));
    expect(PurchaseRequest::count())->toBe(2);

    $this->assertDatabaseHas('purchase_requests', [
        'id' => $purchaseRequestA->id,
        'jadwal_catering_id' => $jadwalA->id,
        'source_context' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
    ]);
    $this->assertDatabaseHas('purchase_requests', [
        'id' => $purchaseRequestB->id,
        'jadwal_catering_id' => $jadwalB->id,
        'source_context' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
    ]);
});

test('petugas cannot create purchase request from catering shortage', function () {
    $petugas = User::factory()->create(['role' => User::ROLE_STAFF]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-PR-002E',
        'nama_barang' => 'Telur Puyuh',
        'kategori' => 'Protein',
        'stok' => 1,
        'min_stock' => 1,
        'satuan' => 'Butir',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Sate Telur',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = createPurchaseRequestDraftSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 4,
        'satuan' => 'Butir',
    ]);

    $this->actingAs($petugas)
        ->post(route('purchase-requests.store-from-catering', $jadwal), [
            'mode' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
        ])
        ->assertForbidden();

    expect(PurchaseRequest::count())->toBe(0);
});

test('manager can create manual purchase order', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-PR-MANUAL-001',
        'nama_barang' => 'Beras Premium',
        'kategori' => 'Groceries',
        'stok' => 4,
        'min_stock' => 1,
        'satuan' => 'Kg',
    ]);

    $response = $this->actingAs($manager)->post(route('purchase-requests.store'), [
        'judul' => 'PO Belanja Manual',
        'needed_at' => now()->addDays(1)->toDateString(),
        'notes' => 'Pembelian langsung dari user',
        'items' => [
            [
                'barang_id' => $barang->id,
                'qty_requested' => 10,
                'estimated_unit_price' => 12000,
                'actual_unit_price' => '',
                'satuan' => '',
                'reason' => 'Restock',
            ],
            [
                'nama_barang_manual' => 'Cup Dessert',
                'qty_requested' => 25,
                'satuan' => 'Pcs',
                'reason' => 'Kemasan event',
            ],
        ],
    ]);

    $purchaseRequest = PurchaseRequest::firstOrFail();

    $response->assertRedirect(route('purchase-requests.show', $purchaseRequest));
    expect($purchaseRequest->source_context)->toBe(PurchaseRequest::SOURCE_MANUAL);
    expect($purchaseRequest->jadwal_catering_id)->toBeNull();
    expect($purchaseRequest->requested_by)->toBe($manager->id);
    expect($purchaseRequest->total_items)->toBe(2);
    expect($purchaseRequest->total_shortage_qty)->toBe(35);
    expect($purchaseRequest->nomor_pr)->toStartWith('PO-');

    $this->assertDatabaseHas('purchase_request_items', [
        'purchase_request_id' => $purchaseRequest->id,
        'barang_id' => $barang->id,
        'qty_required' => 10,
        'qty_available' => 4,
        'qty_shortage' => 10,
        'qty_requested' => 10,
        'estimated_unit_price' => 12000,
        'actual_unit_price' => null,
        'satuan' => 'Kg',
    ]);
    $this->assertDatabaseHas('purchase_request_items', [
        'purchase_request_id' => $purchaseRequest->id,
        'barang_id' => null,
        'nama_barang_manual' => 'Cup Dessert',
        'qty_requested' => 25,
        'satuan' => 'Pcs',
    ]);
});

test('petugas cannot create manual purchase order', function () {
    $petugas = User::factory()->create(['role' => User::ROLE_STAFF]);

    $this->actingAs($petugas)
        ->post(route('purchase-requests.store'), [
            'judul' => 'PO Tidak Diizinkan',
            'items' => [
                [
                    'nama_barang_manual' => 'Barang Manual',
                    'qty_requested' => 1,
                ],
            ],
        ])
        ->assertForbidden();

    expect(PurchaseRequest::count())->toBe(0);
});

test('petugas can update purchase request estimated and actual prices', function () {
    $petugas = User::factory()->create(['role' => User::ROLE_STAFF]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-PR-COST-001',
        'nama_barang' => 'Telur Ayam',
        'kategori' => 'Daging & Lauk',
        'stok' => 5,
        'min_stock' => 1,
        'satuan' => 'Butir',
    ]);
    $purchaseRequest = PurchaseRequest::create([
        'nomor_pr' => 'PO-TEST-COST-001',
        'status' => PurchaseRequest::STATUS_OPEN,
        'source_context' => PurchaseRequest::SOURCE_MANUAL,
        'judul' => 'PO Harga Test',
        'total_items' => 1,
        'total_shortage_qty' => 10,
    ]);
    $item = PurchaseRequestItem::create([
        'purchase_request_id' => $purchaseRequest->id,
        'barang_id' => $barang->id,
        'qty_required' => 10,
        'qty_available' => 5,
        'qty_shortage' => 10,
        'qty_requested' => 10,
        'satuan' => 'Butir',
    ]);

    $this->actingAs($petugas)
        ->put(route('purchase-requests.costs.update', $purchaseRequest), [
            'estimated_unit_prices' => [
                $item->id => 2500,
            ],
            'actual_unit_prices' => [
                $item->id => 2750,
            ],
        ])
        ->assertRedirect(route('purchase-requests.show', $purchaseRequest));

    $this->assertDatabaseHas('purchase_request_items', [
        'id' => $item->id,
        'estimated_unit_price' => 2500,
        'actual_unit_price' => 2750,
    ]);
});

test('cancelled purchase request cannot be reopened when another replacement PR already exists', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $jadwal = createPurchaseRequestDraftSchedule();

    $cancelledPurchaseRequest = PurchaseRequest::create([
        'nomor_pr' => 'PR-TEST-CANCELLED-002',
        'jadwal_catering_id' => $jadwal->id,
        'requested_by' => $manager->id,
        'status' => PurchaseRequest::STATUS_CANCELLED,
        'source_context' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
        'judul' => 'PR Lama',
        'needed_at' => $jadwal->tanggal,
        'total_items' => 1,
        'total_shortage_qty' => 1,
    ]);

    PurchaseRequest::create([
        'nomor_pr' => 'PR-TEST-OPEN-002',
        'jadwal_catering_id' => $jadwal->id,
        'requested_by' => $manager->id,
        'status' => PurchaseRequest::STATUS_OPEN,
        'source_context' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
        'judul' => 'PR Pengganti',
        'needed_at' => $jadwal->tanggal,
        'total_items' => 1,
        'total_shortage_qty' => 1,
    ]);

    $response = $this->from(route('purchase-requests.show', $cancelledPurchaseRequest))
        ->actingAs($manager)
        ->put(route('purchase-requests.update', $cancelledPurchaseRequest), [
            'status' => PurchaseRequest::STATUS_OPEN,
            'notes' => 'Coba aktifkan ulang',
        ]);

    $response->assertRedirect(route('purchase-requests.show', $cancelledPurchaseRequest));
    $response->assertSessionHasErrors('status');
    expect($cancelledPurchaseRequest->fresh()->status)->toBe(PurchaseRequest::STATUS_CANCELLED);
});

test('purchase request cannot be created when catering schedule has no shortage', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-PR-003',
        'nama_barang' => 'Wortel',
        'kategori' => 'Sayur',
        'stok' => 20,
        'min_stock' => 1,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Capcay',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = createPurchaseRequestDraftSchedule();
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

    $response = $this->from(route('jadwal-catering.estimasi', $jadwal))
        ->actingAs($admin)
        ->post(route('purchase-requests.store-from-catering', $jadwal), [
            'mode' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
        ]);

    $response->assertRedirect(route('jadwal-catering.estimasi', $jadwal));
    $response->assertSessionHasErrors('purchase_request');
    expect(PurchaseRequest::count())->toBe(0);
    expect(PurchaseRequestItem::count())->toBe(0);
});

test('purchase request status can be updated', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $purchaseRequest = PurchaseRequest::create([
        'nomor_pr' => 'PR-TEST-0001',
        'status' => PurchaseRequest::STATUS_OPEN,
        'source_context' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
        'judul' => 'Purchase Request Test',
        'total_items' => 1,
        'total_shortage_qty' => 4,
    ]);

    $response = $this->actingAs($manager)->put(route('purchase-requests.update', $purchaseRequest), [
        'status' => PurchaseRequest::STATUS_COMPLETED,
        'notes' => 'Barang sudah dibeli.',
    ]);

    $response->assertRedirect(route('purchase-requests.show', $purchaseRequest));
    $this->assertDatabaseHas('purchase_requests', [
        'id' => $purchaseRequest->id,
        'status' => PurchaseRequest::STATUS_COMPLETED,
        'notes' => 'Barang sudah dibeli.',
    ]);
});

test('completing purchase request automatically receives requested stock once', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-PR-RECEIVE-001',
        'nama_barang' => 'Minyak Goreng',
        'kategori' => 'Groceries',
        'stok' => 3,
        'min_stock' => 1,
        'satuan' => 'Liter',
    ]);
    $purchaseRequest = PurchaseRequest::create([
        'nomor_pr' => 'PO-TEST-RECEIVE-001',
        'status' => PurchaseRequest::STATUS_OPEN,
        'source_context' => PurchaseRequest::SOURCE_MANUAL,
        'judul' => 'PO Restock Minyak',
        'total_items' => 1,
        'total_shortage_qty' => 7,
    ]);
    $item = PurchaseRequestItem::create([
        'purchase_request_id' => $purchaseRequest->id,
        'barang_id' => $barang->id,
        'qty_required' => 7,
        'qty_available' => 3,
        'qty_shortage' => 7,
        'qty_requested' => 7,
        'satuan' => 'Liter',
        'reason' => 'Restock',
    ]);

    $this->actingAs($manager)->put(route('purchase-requests.update', $purchaseRequest), [
        'status' => PurchaseRequest::STATUS_COMPLETED,
        'notes' => 'Barang sudah diterima.',
        'received_quantities' => [
            $item->id => 5,
        ],
    ])->assertRedirect(route('purchase-requests.show', $purchaseRequest));

    expect($barang->fresh()->stok)->toBe(8);
    expect($item->fresh()->qty_received)->toBe(5);
    $this->assertDatabaseHas('stock_movements', [
        'barang_id' => $barang->id,
        'type' => 'in',
        'quantity' => 5,
        'before_stock' => 3,
        'after_stock' => 8,
        'reference' => 'PO-TEST-RECEIVE-001 / item #'.$item->id,
    ]);

    $this->actingAs($manager)->put(route('purchase-requests.update', $purchaseRequest), [
        'status' => PurchaseRequest::STATUS_COMPLETED,
        'notes' => 'Simpan ulang status completed.',
    ])->assertRedirect(route('purchase-requests.show', $purchaseRequest));

    expect($barang->fresh()->stok)->toBe(8);
    expect(StockMovement::where('reference', 'PO-TEST-RECEIVE-001 / item #'.$item->id)->count())->toBe(1);
});

test('petugas cannot update purchase request status', function () {
    $petugas = User::factory()->create(['role' => User::ROLE_STAFF]);
    $purchaseRequest = PurchaseRequest::create([
        'nomor_pr' => 'PR-TEST-0003',
        'status' => PurchaseRequest::STATUS_OPEN,
        'source_context' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
        'judul' => 'Purchase Request Restricted Update',
        'total_items' => 1,
        'total_shortage_qty' => 2,
    ]);

    $this->actingAs($petugas)
        ->put(route('purchase-requests.update', $purchaseRequest), [
            'status' => PurchaseRequest::STATUS_COMPLETED,
            'notes' => 'Coba ubah status',
        ])
        ->assertForbidden();

    expect($purchaseRequest->fresh()->status)->toBe(PurchaseRequest::STATUS_OPEN);
});

test('manager can view purchase request index', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    PurchaseRequest::create([
        'nomor_pr' => 'PR-TEST-0002',
        'status' => PurchaseRequest::STATUS_OPEN,
        'source_context' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
        'judul' => 'Purchase Request Visibility Test',
        'total_items' => 1,
        'total_shortage_qty' => 2,
    ]);

    $this->actingAs($manager)
        ->get(route('purchase-requests.index'))
        ->assertOk()
        ->assertSee('Purchase Request Visibility Test');
});

test('manager can export purchase request as pdf and excel', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-PR-EXPORT-001',
        'nama_barang' => 'Beras Premium',
        'kategori' => 'Groceries',
        'stok' => 10,
        'min_stock' => 1,
        'satuan' => 'Kg',
    ]);
    $purchaseRequest = PurchaseRequest::create([
        'nomor_pr' => 'PO-TEST-EXPORT-001',
        'status' => PurchaseRequest::STATUS_OPEN,
        'source_context' => PurchaseRequest::SOURCE_MANUAL,
        'judul' => 'PO Export Test',
        'total_items' => 1,
        'total_shortage_qty' => 5,
    ]);
    PurchaseRequestItem::create([
        'purchase_request_id' => $purchaseRequest->id,
        'barang_id' => $barang->id,
        'qty_required' => 5,
        'qty_available' => 10,
        'qty_shortage' => 5,
        'qty_requested' => 5,
        'satuan' => 'Kg',
        'reason' => 'Belanja mingguan',
    ]);

    $this->actingAs($manager)
        ->get(route('purchase-requests.export.pdf', $purchaseRequest))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($manager)
        ->get(route('purchase-requests.export.excel', $purchaseRequest))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});
