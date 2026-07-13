<?php

use App\Models\Barang;
use App\Models\JadwalCatering;
use App\Models\JadwalCateringBahan;
use App\Models\JadwalCateringMenu;
use App\Models\Menu;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Support\Facades\Http;

function createAiDraftSchedule(): JadwalCatering
{
    return JadwalCatering::create([
        'tanggal' => now()->addDays(2)->toDateString(),
        'sesi' => 'Siang',
        'lokasi_pengiriman' => 'Gedung Serbaguna',
        'status' => JadwalCatering::STATUS_DRAFT,
        'porsi' => 60,
        'catatan' => 'Estimasi AI',
    ]);
}

test('draft schedule can generate ai estimate with matched and manual ingredients', function () {
    config()->set('services.openai.api_key', 'test-key');
    config()->set('services.openai.catering_estimate_model', 'gpt-5-mini');

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-AI-001',
        'nama_barang' => 'Beras Premium',
        'kategori' => 'Karbohidrat',
        'stok' => 50,
        'min_stock' => 5,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Nasi Box Spesial',
        'kategori' => 'Nasi Box',
        'base_pax' => 30,
        'deskripsi' => 'Nasi box dengan lauk komplit',
    ]);
    $jadwal = createAiDraftSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 60,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 1,
        'satuan' => 'Kg',
    ]);

    Http::fake([
        'https://api.openai.com/v1/responses' => Http::response([
            'output' => [
                [
                    'type' => 'message',
                    'content' => [
                        [
                            'type' => 'output_text',
                            'text' => json_encode([
                                'menus' => [
                                    [
                                        'jadwal_menu_id' => $jadwalMenu->id,
                                        'ingredients' => [
                                            [
                                                'nama_bahan' => 'Beras Premium',
                                                'matched_barang_id' => $barang->id,
                                                'qty_estimasi' => 8,
                                                'satuan' => 'Kg',
                                                'catatan' => '',
                                            ],
                                            [
                                                'nama_bahan' => 'Daun Pisang',
                                                'matched_barang_id' => 0,
                                                'qty_estimasi' => 60,
                                                'satuan' => 'Lembar',
                                                'catatan' => 'Pelapis box',
                                            ],
                                        ],
                                    ],
                                ],
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $response = $this->actingAs($admin)->post(route('jadwal-catering.estimate-ai', $jadwal));

    $response->assertRedirect(route('jadwal-catering.estimasi', $jadwal));
    $this->assertDatabaseHas('jadwal_catering_bahan', [
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 8,
        'satuan' => 'Kg',
    ]);
    $this->assertDatabaseHas('jadwal_catering_bahan', [
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => null,
        'nama_barang_manual' => 'Daun Pisang',
        'qty_estimasi' => 60,
        'satuan' => 'Lembar',
    ]);
    $this->assertDatabaseMissing('jadwal_catering_bahan', [
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'qty_estimasi' => 1,
    ]);
});

test('creating schedule with typed manual menus triggers ai estimate automatically', function () {
    config()->set('services.openai.api_key', 'test-key');
    config()->set('services.openai.catering_estimate_model', 'gpt-5-mini');

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-AI-001A',
        'nama_barang' => 'Daging Sapi',
        'kategori' => 'Protein',
        'stok' => 25,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);

    Http::fake([
        'https://api.openai.com/v1/responses' => function (\Illuminate\Http\Client\Request $request) use ($barang) {
            $payload = $request->data();
            $decodedPrompt = json_decode($payload['input'][1]['content'][0]['text'] ?? '{}', true);
            $jadwalMenuId = $decodedPrompt['menus'][0]['jadwal_menu_id'] ?? 0;

            return Http::response([
                'output' => [
                    [
                        'type' => 'message',
                        'content' => [
                            [
                                'type' => 'output_text',
                                'text' => json_encode([
                                    'menus' => [
                                        [
                                            'jadwal_menu_id' => $jadwalMenuId,
                                            'ingredients' => [
                                                [
                                                    'nama_bahan' => 'Daging Sapi',
                                                    'matched_barang_id' => $barang->id,
                                                    'qty_estimasi' => 8,
                                                    'satuan' => 'Kg',
                                                    'catatan' => 'Potong dadu untuk rendang',
                                                ],
                                                [
                                                    'nama_bahan' => 'Santan',
                                                    'matched_barang_id' => 0,
                                                    'qty_estimasi' => 6,
                                                    'satuan' => 'Liter',
                                                    'catatan' => '',
                                                ],
                                            ],
                                        ],
                                    ],
                                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            ],
                        ],
                    ],
                ],
            ], 200);
        },
    ]);

    $response = $this->actingAs($admin)->post(route('jadwal-catering.store'), [
        'tanggal' => now()->addDays(3)->toDateString(),
        'sesi' => 'Siang',
        'lokasi_pengiriman' => 'Gedung Serbaguna',
        'porsi' => 40,
        'menus' => [
            [
                'menu_name' => 'Rendang Sapi',
                'jumlah_pax' => 40,
            ],
        ],
    ]);

    $jadwal = JadwalCatering::latest('id')->firstOrFail();
    $jadwalMenu = JadwalCateringMenu::where('jadwal_catering_id', $jadwal->id)->firstOrFail();

    $response->assertRedirect(route('jadwal-catering.estimasi', $jadwal));
    $this->assertDatabaseHas('jadwal_catering_menus', [
        'id' => $jadwalMenu->id,
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => null,
        'nama_menu_manual' => 'Rendang Sapi',
        'jumlah_pax' => 40,
    ]);
    $this->assertDatabaseHas('jadwal_catering_bahan', [
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 8,
        'satuan' => 'Kg',
    ]);
    $this->assertDatabaseHas('jadwal_catering_bahan', [
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => null,
        'nama_barang_manual' => 'Santan',
        'qty_estimasi' => 6,
        'satuan' => 'Liter',
    ]);
});

test('manual approved ingredients create purchase request and block stock confirmation', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-AI-002',
        'nama_barang' => 'Ayam Fillet',
        'kategori' => 'Protein',
        'stok' => 20,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ayam Panggang',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = createAiDraftSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barang->id,
        'qty_estimasi' => 6,
        'satuan' => 'Kg',
    ]);
    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => null,
        'nama_barang_manual' => 'Cup Dessert',
        'qty_estimasi' => 40,
        'satuan' => 'Pcs',
    ]);

    $this->actingAs($admin)->post(route('jadwal-catering.submit', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $this->actingAs($admin)->post(route('jadwal-catering.approve', $jadwal), [
        'approved_material_keys' => [
            'barang:'.$barang->id,
            'manual:cup dessert',
        ],
    ])->assertRedirect(route('jadwal-catering.show', $jadwal));

    expect($jadwal->fresh()->status)->toBe(JadwalCatering::STATUS_APPROVED);

    $purchaseRequest = PurchaseRequest::query()
        ->where('jadwal_catering_id', $jadwal->id)
        ->where('source_context', PurchaseRequest::SOURCE_DRAFT_SHORTAGE)
        ->first();

    expect($purchaseRequest)->not->toBeNull();
    $this->assertDatabaseHas('purchase_request_items', [
        'purchase_request_id' => $purchaseRequest->id,
        'barang_id' => null,
        'nama_barang_manual' => 'Cup Dessert',
        'qty_shortage' => 40,
        'satuan' => 'Pcs',
    ]);

    $response = $this->from(route('jadwal-catering.show', $jadwal))
        ->actingAs($admin)
        ->post(route('jadwal-catering.confirm', $jadwal));

    $response->assertRedirect(route('jadwal-catering.show', $jadwal));
    $response->assertSessionHasErrors('jadwal');
    expect($jadwal->fresh()->status)->toBe(JadwalCatering::STATUS_APPROVED);
    expect($barang->fresh()->stok)->toBe(20);
});

test('manager can map manual ingredient directly from pending approval estimasi page', function () {
    $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
    $barang = Barang::create([
        'kode_barang' => 'BRG-AI-003',
        'nama_barang' => 'Daun Pisang',
        'kategori' => 'Pelengkap',
        'stok' => 120,
        'min_stock' => 10,
        'satuan' => 'Lembar',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Nasi Bakar',
        'kategori' => 'Nasi Box',
        'base_pax' => 20,
    ]);
    $jadwal = createAiDraftSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);
    $bahan = JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => null,
        'nama_barang_manual' => 'Daun Pisang',
        'qty_estimasi' => 40,
        'satuan' => 'Lembar',
        'is_approved' => true,
    ]);

    $this->actingAs($manager)->post(route('jadwal-catering.submit', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $response = $this->actingAs($manager)->post(route('jadwal-catering.bahan.map', [$jadwal, $jadwalMenu, $bahan]), [
        'barang_id' => $barang->id,
        'mapped_bahan_id' => $bahan->id,
    ]);

    $response->assertRedirect(route('jadwal-catering.estimasi', $jadwal).'#bahan-'.$bahan->id);
    $this->assertDatabaseHas('jadwal_catering_bahan', [
        'id' => $bahan->id,
        'barang_id' => $barang->id,
        'nama_barang_manual' => null,
        'satuan' => 'Lembar',
    ]);
});

test('mapping approved manual ingredient cancels stale shortage pr and allows confirmation', function () {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $barangAyam = Barang::create([
        'kode_barang' => 'BRG-AI-004',
        'nama_barang' => 'Ayam Fillet',
        'kategori' => 'Protein',
        'stok' => 20,
        'min_stock' => 2,
        'satuan' => 'Kg',
    ]);
    $barangDessert = Barang::create([
        'kode_barang' => 'BRG-AI-005',
        'nama_barang' => 'Cup Dessert',
        'kategori' => 'Pelengkap',
        'stok' => 100,
        'min_stock' => 5,
        'satuan' => 'Pcs',
    ]);
    $menu = Menu::create([
        'nama_menu' => 'Ayam Panggang',
        'kategori' => 'Lauk',
        'base_pax' => 20,
    ]);
    $jadwal = createAiDraftSchedule();
    $jadwalMenu = JadwalCateringMenu::create([
        'jadwal_catering_id' => $jadwal->id,
        'menu_id' => $menu->id,
        'jumlah_pax' => 40,
    ]);

    JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => $barangAyam->id,
        'qty_estimasi' => 6,
        'satuan' => 'Kg',
    ]);
    $manualBahan = JadwalCateringBahan::create([
        'jadwal_catering_menu_id' => $jadwalMenu->id,
        'barang_id' => null,
        'nama_barang_manual' => 'Cup Dessert',
        'qty_estimasi' => 40,
        'satuan' => 'Pcs',
    ]);

    $this->actingAs($admin)->post(route('jadwal-catering.submit', $jadwal))
        ->assertRedirect(route('jadwal-catering.estimasi', $jadwal));

    $this->actingAs($admin)->post(route('jadwal-catering.approve', $jadwal), [
        'approved_material_keys' => [
            'barang:'.$barangAyam->id,
            'manual:cup dessert',
        ],
    ])->assertRedirect(route('jadwal-catering.show', $jadwal));

    $purchaseRequest = PurchaseRequest::query()
        ->where('jadwal_catering_id', $jadwal->id)
        ->where('source_context', PurchaseRequest::SOURCE_DRAFT_SHORTAGE)
        ->first();

    expect($purchaseRequest)->not->toBeNull();

    $this->actingAs($admin)->post(route('jadwal-catering.bahan.map', [$jadwal, $jadwalMenu, $manualBahan]), [
        'barang_id' => $barangDessert->id,
        'mapped_bahan_id' => $manualBahan->id,
    ])->assertRedirect(route('jadwal-catering.estimasi', $jadwal).'#bahan-'.$manualBahan->id);

    expect($purchaseRequest->fresh()->status)->toBe(PurchaseRequest::STATUS_CANCELLED);
    expect($purchaseRequest->items()->count())->toBe(0);

    $response = $this->actingAs($admin)->post(route('jadwal-catering.confirm', $jadwal));

    $response->assertRedirect(route('jadwal-catering.estimasi', $jadwal));
    expect($jadwal->fresh()->status)->toBe(JadwalCatering::STATUS_CONFIRMED);
    expect($barangAyam->fresh()->stok)->toBe(14);
    expect($barangDessert->fresh()->stok)->toBe(60);
    $this->assertDatabaseHas('stock_movements', [
        'barang_id' => $barangDessert->id,
        'type' => 'out',
        'quantity' => 40,
        'reference' => 'Konfirmasi Catering #'.$jadwal->id,
    ]);
});
