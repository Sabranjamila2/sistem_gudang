<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\JadwalCatering;
use App\Models\JadwalCateringBahan;
use App\Models\Menu;
use App\Models\PurchaseRequest;
use App\Models\StockMovement;
use App\Services\CateringAiEstimateService;
use App\Services\CateringMaterialRecapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JadwalCateringController extends Controller
{
    public function index(Request $request)
    {
        $start = $request->input('start_date');
        $end = $request->input('end_date');
        $status = $request->input('status');

        $query = JadwalCatering::query()
            ->withCount('jadwalMenus')
            ->with('jadwalMenus.menu:id,nama_menu');

        if ($start) {
            $query->whereDate('tanggal', '>=', $start);
        }
        if ($end) {
            $query->whereDate('tanggal', '<=', $end);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $jadwals = $query
            ->orderBy('tanggal')
            ->orderBy('sesi')
            ->paginate(10)
            ->withQueryString();

        return view('jadwal-catering.index', compact('jadwals'));
    }

    public function create()
    {
        return view('jadwal-catering.create', [
            'menus' => collect(),
        ]);
    }

    public function store(Request $request, CateringAiEstimateService $aiEstimateService)
    {
        $validatedData = $this->validateSchedule($request);
        $selectedMenus = $this->normalizeSelectedMenus($request, (int) $validatedData['porsi']);
        $shouldAutoGenerateAi = $request->has('menus') && $selectedMenus->isNotEmpty();

        $jadwalCatering = DB::transaction(function () use ($validatedData, $selectedMenus) {
            $jadwalCatering = JadwalCatering::create(array_merge($validatedData, [
                'status' => JadwalCatering::STATUS_DRAFT,
            ]));

            if ($selectedMenus->isNotEmpty()) {
                foreach ($selectedMenus as $selectedMenu) {
                    $jadwalMenu = $jadwalCatering->jadwalMenus()->create([
                        'menu_id' => $selectedMenu['menu_id'],
                        'nama_menu_manual' => $selectedMenu['nama_menu_manual'],
                        'jumlah_pax' => (int) $selectedMenu['jumlah_pax'],
                        'catatan' => $selectedMenu['catatan'],
                    ]);

                    if ($jadwalMenu->usesMasterMenu()) {
                        $jadwalMenu->syncBahansFromTemplate(true);
                    }
                }
            }

            return $jadwalCatering;
        });

        $message = $selectedMenus->isNotEmpty()
            ? 'Jadwal catering berhasil dibuat.'
            : 'Jadwal catering berhasil dibuat. Lanjutkan dengan menambahkan menu dan estimasi bahan.';

        if ($shouldAutoGenerateAi) {
            $aiResult = $this->tryAutoGenerateAiEstimate($jadwalCatering, $aiEstimateService);
            $message .= $aiResult['message'] !== null ? ' '.$aiResult['message'] : '';

            return redirect()->route('jadwal-catering.estimasi', $jadwalCatering)->with('success', trim($message));
        }

        if ($selectedMenus->isNotEmpty()) {
            $message .= ' Menu dan estimasi awal langsung dibentuk sesuai pax yang Anda isi.';
        }

        return redirect()->route('jadwal-catering.show', $jadwalCatering)->with('success', $message);
    }

    public function show(JadwalCatering $jadwalCatering)
    {
        $jadwalCatering->load([
            'jadwalMenus.menu',
            'jadwalMenus.bahans.barang',
        ]);

        [$materialRecap, $hasInsufficientStock, $pendingActualCount, $hasAdjustmentShortage] = $this->buildMaterialRecap($jadwalCatering);

        return view('jadwal-catering.show', compact('jadwalCatering', 'materialRecap', 'hasInsufficientStock', 'pendingActualCount', 'hasAdjustmentShortage'));
    }

    public function edit(JadwalCatering $jadwalCatering)
    {
        abort_unless($jadwalCatering->isDraft(), 422, 'Hanya jadwal draft yang dapat diubah.');

        return view('jadwal-catering.edit', compact('jadwalCatering'));
    }

    public function update(Request $request, JadwalCatering $jadwalCatering)
    {
        abort_unless($jadwalCatering->isDraft(), 422, 'Hanya jadwal draft yang dapat diubah.');

        $validatedData = $this->validateSchedule($request);

        $jadwalCatering->update($validatedData);

        return redirect()->route('jadwal-catering.show', $jadwalCatering)->with('success', 'Data jadwal catering berhasil diperbarui.');
    }

    public function destroy(JadwalCatering $jadwalCatering)
    {
        abort_unless($jadwalCatering->isDraft(), 422, 'Hanya jadwal draft yang dapat dihapus.');

        $jadwalCatering->delete();

        return redirect()->route('jadwal-catering.index')->with('success', 'Jadwal catering berhasil dihapus.');
    }

    public function estimasi(JadwalCatering $jadwalCatering)
    {
        $jadwalCatering->load([
            'jadwalMenus.menu',
            'jadwalMenus.bahans.barang',
        ]);

        [$materialRecap, $hasInsufficientStock, $pendingActualCount, $hasAdjustmentShortage] = $this->buildMaterialRecap($jadwalCatering);
        $barangs = Barang::orderBy('kode_barang')
            ->orderBy('nama_barang')
            ->get(['id', 'kode_barang', 'nama_barang', 'stok', 'satuan']);

        return view('jadwal-catering.estimasi', compact(
            'jadwalCatering',
            'materialRecap',
            'hasInsufficientStock',
            'pendingActualCount',
            'hasAdjustmentShortage',
            'barangs'
        ));
    }

    public function generateAiEstimate(JadwalCatering $jadwalCatering, CateringAiEstimateService $aiEstimateService)
    {
        abort_unless($jadwalCatering->isDraft(), 422, 'Estimasi AI hanya bisa dijalankan saat jadwal masih draft.');

        $jadwalCatering->load([
            'jadwalMenus.menu',
        ]);

        if ($jadwalCatering->jadwalMenus->isEmpty()) {
            throw ValidationException::withMessages([
                'ai_estimate' => 'Tambahkan minimal satu menu sebelum generate estimasi AI.',
            ]);
        }

        $generatedMenus = $aiEstimateService->generate($jadwalCatering);
        $this->applyAiEstimateToSchedule($jadwalCatering, $generatedMenus);

        return redirect()
            ->route('jadwal-catering.estimasi', $jadwalCatering)
            ->with('success', 'Estimasi bahan berhasil digenerate ulang dengan AI. Review kembali hasilnya sebelum dikirim untuk approval.');
    }

    public function submitForApproval(JadwalCatering $jadwalCatering)
    {
        abort_unless($jadwalCatering->isDraft(), 422, 'Hanya jadwal draft yang bisa dikirim untuk approval.');

        $jadwalCatering->load([
            'jadwalMenus.menu',
            'jadwalMenus.bahans.barang',
        ]);

        if ($jadwalCatering->jadwalMenus->isEmpty()) {
            throw ValidationException::withMessages([
                'jadwal' => 'Tambahkan minimal satu menu sebelum jadwal dikirim untuk approval.',
            ]);
        }

        [$materialRecap] = $this->buildMaterialRecap($jadwalCatering);

        if ($materialRecap->isEmpty()) {
            throw ValidationException::withMessages([
                'jadwal' => 'Lengkapi estimasi bahan terlebih dahulu sebelum jadwal dikirim untuk approval.',
            ]);
        }

        DB::transaction(function () use ($jadwalCatering): void {
            $menuIds = $jadwalCatering->jadwalMenus()->pluck('id');

            if ($menuIds->isNotEmpty()) {
                JadwalCateringBahan::query()
                    ->whereIn('jadwal_catering_menu_id', $menuIds)
                    ->update(['is_approved' => true]);
            }

            $jadwalCatering->update([
                'status' => JadwalCatering::STATUS_PENDING_APPROVAL,
            ]);
        });

        return redirect()
            ->route('jadwal-catering.estimasi', $jadwalCatering)
            ->with('success', 'Jadwal catering berhasil dikirim untuk approval admin/manajer.');
    }

    public function approve(Request $request, JadwalCatering $jadwalCatering, CateringMaterialRecapService $recapService)
    {
        abort_unless($jadwalCatering->isPendingApproval(), 422, 'Hanya jadwal yang menunggu approval yang bisa diproses.');

        $jadwalCatering->load([
            'jadwalMenus.menu',
            'jadwalMenus.bahans.barang',
        ]);

        [$materialRecap] = $this->buildMaterialRecap($jadwalCatering);

        if ($materialRecap->isEmpty()) {
            throw ValidationException::withMessages([
                'approval' => 'Belum ada estimasi bahan yang bisa diproses.',
            ]);
        }

        $validMaterialKeys = $materialRecap->pluck('material_key')->filter()->values()->all();

        $validated = $request->validate([
            'approved_material_keys' => ['nullable', 'array'],
            'approved_material_keys.*' => ['string', Rule::in($validMaterialKeys)],
        ]);

        $approvedMaterialKeys = collect($validated['approved_material_keys'] ?? [])
            ->map(fn ($value) => (string) $value)
            ->unique()
            ->values();

        if ($approvedMaterialKeys->isEmpty()) {
            throw ValidationException::withMessages([
                'approval' => 'Pilih minimal satu bahan yang disetujui.',
            ]);
        }

        $result = DB::transaction(function () use ($jadwalCatering, $approvedMaterialKeys, $recapService) {
            $lockedSchedule = JadwalCatering::query()
                ->with([
                    'jadwalMenus.menu',
                    'jadwalMenus.bahans.barang',
                ])
                ->lockForUpdate()
                ->findOrFail($jadwalCatering->id);

            abort_unless($lockedSchedule->isPendingApproval(), 422, 'Jadwal ini tidak lagi berada pada status menunggu approval.');

            $approvedLookup = $approvedMaterialKeys->flip();

            $lockedSchedule->jadwalMenus
                ->flatMap(fn ($jadwalMenu) => $jadwalMenu->bahans)
                ->each(function (JadwalCateringBahan $bahan) use ($approvedLookup): void {
                    $bahan->update([
                        'is_approved' => $approvedLookup->has($bahan->materialKey()),
                    ]);
                });

            $lockedSchedule->update([
                'status' => JadwalCatering::STATUS_APPROVED,
            ]);

            $lockedSchedule->refresh()->load([
                'jadwalMenus.menu',
                'jadwalMenus.bahans.barang',
            ]);

            return $this->ensureDraftShortagePurchaseRequest($lockedSchedule, $recapService);
        });

        $message = 'Approval bahan selesai. Item yang tidak diceklis dikeluarkan dari estimasi final.';

        if ($result['purchaseRequest'] && $result['created']) {
            $message .= ' Purchase request kekurangan stok dibuat otomatis.';
        } elseif ($result['purchaseRequest']) {
            $message .= ' Purchase request kekurangan stok yang sudah ada tetap dipakai.';
        }

        return redirect()
            ->route('jadwal-catering.show', $jadwalCatering)
            ->with('success', $message);
    }

    public function confirm(JadwalCatering $jadwalCatering)
    {
        abort_unless($jadwalCatering->isApproved(), 422, 'Hanya jadwal yang sudah disetujui yang bisa dikonfirmasi.');

        $jadwalCatering->load([
            'jadwalMenus.menu',
            'jadwalMenus.bahans.barang',
        ]);

        if ($jadwalCatering->jadwalMenus->isEmpty()) {
            throw ValidationException::withMessages([
                'jadwal' => 'Tambahkan minimal satu menu sebelum jadwal dikonfirmasi.',
            ]);
        }

        [$materialRecap] = $this->buildMaterialRecap($jadwalCatering);

        $this->ensureNoManualMaterialsBeforeStockReduction($materialRecap);

        if ($materialRecap->isEmpty()) {
            throw ValidationException::withMessages([
                'jadwal' => 'Tambahkan minimal satu bahan estimasi sebelum jadwal dikonfirmasi.',
            ]);
        }

        DB::transaction(function () use ($jadwalCatering, $materialRecap): void {
            $lockedBarangs = Barang::query()
                ->lockForUpdate()
                ->whereIn('id', $materialRecap->pluck('barang_id')->all())
                ->get()
                ->keyBy('id');

            foreach ($materialRecap as $item) {
                $barang = $lockedBarangs->get($item['barang_id']);

                if (! $barang) {
                    throw ValidationException::withMessages([
                        'jadwal' => 'Ada bahan yang tidak lagi tersedia pada master barang.',
                    ]);
                }

                $before = (int) $barang->stok;
                $qty = (int) $item['qty_estimasi_total'];

                if ($qty > $before) {
                    throw ValidationException::withMessages([
                        'jadwal' => 'Stok tidak mencukupi untuk bahan '.$item['nama_barang'].'.',
                    ]);
                }

                $after = $before - $qty;

                $barang->update(['stok' => $after]);

                StockMovement::create([
                    'barang_id' => $barang->id,
                    'type' => 'out',
                    'quantity' => $qty,
                    'before_stock' => $before,
                    'after_stock' => $after,
                    'reference' => 'Konfirmasi Catering #'.$jadwalCatering->id,
                    'notes' => Str::limit('Konfirmasi estimasi catering: '.$item['menu_breakdown']->implode('; '), 65535),
                    'occurred_at' => now(),
                    'created_by' => Auth::id(),
                ]);
            }

            $jadwalCatering->update([
                'status' => JadwalCatering::STATUS_CONFIRMED,
            ]);
        });

        return redirect()->route('jadwal-catering.estimasi', $jadwalCatering)->with('success', 'Jadwal catering berhasil dikonfirmasi. Stok bahan sudah dikurangi otomatis.');
    }

    public function complete(JadwalCatering $jadwalCatering)
    {
        abort_unless($jadwalCatering->isConfirmed(), 422, 'Hanya jadwal confirmed yang bisa diselesaikan.');

        $jadwalCatering->load([
            'jadwalMenus.menu',
            'jadwalMenus.bahans.barang',
        ]);

        [$materialRecap, , $pendingActualCount] = $this->buildMaterialRecap($jadwalCatering);

        $this->ensureNoManualMaterialsBeforeStockReduction($materialRecap);

        if ($pendingActualCount > 0) {
            throw ValidationException::withMessages([
                'jadwal' => 'Lengkapi qty realisasi untuk semua bahan sebelum menandai jadwal selesai.',
            ]);
        }

        DB::transaction(function () use ($jadwalCatering, $materialRecap): void {
            $lockedBarangs = Barang::query()
                ->lockForUpdate()
                ->whereIn('id', $materialRecap->pluck('barang_id')->all())
                ->get()
                ->keyBy('id');

            foreach ($materialRecap as $item) {
                $barang = $lockedBarangs->get($item['barang_id']);

                if (! $barang) {
                    throw ValidationException::withMessages([
                        'jadwal' => 'Ada bahan yang tidak lagi tersedia pada master barang.',
                    ]);
                }

                $selisihRealisasi = (int) ($item['selisih_realisasi'] ?? 0);
                if ($selisihRealisasi === 0) {
                    continue;
                }

                $before = (int) $barang->stok;
                $qtyAdjustment = abs($selisihRealisasi);

                if ($selisihRealisasi > 0) {
                    if ($qtyAdjustment > $before) {
                        throw ValidationException::withMessages([
                            'jadwal' => 'Stok tidak cukup untuk penyesuaian realisasi bahan '.$item['nama_barang'].'.',
                        ]);
                    }

                    $after = $before - $qtyAdjustment;
                    $notes = 'Penyesuaian catering: realisasi lebih besar dari estimasi, tambah pemakaian '
                        .$qtyAdjustment
                        .($item['satuan'] ? ' '.$item['satuan'] : '')
                        .'.';
                } else {
                    $after = $before + $qtyAdjustment;
                    $notes = 'Penyesuaian catering: sisa bahan dikembalikan ke stok sebanyak '
                        .$qtyAdjustment
                        .($item['satuan'] ? ' '.$item['satuan'] : '')
                        .'.';
                }

                $barang->update(['stok' => $after]);

                StockMovement::create([
                    'barang_id' => $barang->id,
                    'type' => 'adjustment',
                    'quantity' => $qtyAdjustment,
                    'before_stock' => $before,
                    'after_stock' => $after,
                    'reference' => 'Penyesuaian Catering #'.$jadwalCatering->id,
                    'notes' => $notes,
                    'occurred_at' => now(),
                    'created_by' => Auth::id(),
                ]);
            }

            $jadwalCatering->update([
                'status' => JadwalCatering::STATUS_DONE,
            ]);
        });

        return redirect()->route('jadwal-catering.show', $jadwalCatering)->with('success', 'Jadwal catering selesai. Stok akhir sudah disesuaikan berdasarkan realisasi pemakaian bahan.');
    }

    private function validateSchedule(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date'],
            'sesi' => ['required', 'string', 'max:100'],
            'porsi' => ['required', 'integer', 'min:1'],
            'lokasi_pengiriman' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string'],
        ]);
    }

    private function normalizeSelectedMenus(Request $request, int $defaultPax): Collection
    {
        $validated = $request->validate([
            'menus' => ['nullable', 'array'],
            'menus.*.menu_name' => ['nullable', 'string', 'max:150'],
            'menus.*.menu_id' => ['nullable', 'integer', Rule::exists('menus', 'id')],
            'menus.*.jumlah_pax' => ['nullable', 'integer', 'min:1'],
            'menu_ids' => ['nullable', 'array'],
            'menu_ids.*' => ['integer', Rule::exists('menus', 'id'), 'distinct'],
        ]);
        $masterMenus = Menu::query()
            ->orderBy('id')
            ->get(['id', 'nama_menu'])
            ->keyBy('id');
        $menusByNormalizedName = $masterMenus
            ->groupBy(fn (Menu $menu) => $this->normalizeMenuName($menu->nama_menu));

        $rows = collect($validated['menus'] ?? [])
            ->map(function ($row) use ($defaultPax, $masterMenus, $menusByNormalizedName) {
                $menuId = isset($row['menu_id']) && $row['menu_id'] !== ''
                    ? (int) $row['menu_id']
                    : null;
                $typedMenuName = trim((string) ($row['menu_name'] ?? ''));
                $typedNormalizedName = $this->normalizeMenuName($typedMenuName);
                $matchedMenu = $menuId !== null
                    ? $masterMenus->get($menuId)
                    : $this->resolveMasterMenuByName($typedNormalizedName, $menusByNormalizedName);

                return [
                    'menu_id' => $matchedMenu?->id,
                    'nama_menu_manual' => $matchedMenu ? null : ($typedMenuName !== '' ? $typedMenuName : null),
                    'jumlah_pax' => (int) ($row['jumlah_pax'] ?? $defaultPax),
                    'catatan' => null,
                    'menu_key' => $matchedMenu
                        ? 'master:'.$matchedMenu->id
                        : ($typedNormalizedName !== null ? 'manual:'.$typedNormalizedName : null),
                ];
            })
            ->filter(fn ($row) => $row['menu_key'] !== null)
            ->values();

        if ($rows->isEmpty()) {
            $rows = collect($validated['menu_ids'] ?? [])
                ->map(function ($menuId) use ($masterMenus, $defaultPax) {
                    $matchedMenu = $masterMenus->get((int) $menuId);

                    return [
                        'menu_id' => $matchedMenu?->id,
                        'nama_menu_manual' => null,
                        'jumlah_pax' => $defaultPax,
                        'catatan' => null,
                        'menu_key' => $matchedMenu ? 'master:'.$matchedMenu->id : null,
                    ];
                })
                ->filter(fn ($row) => $row['menu_key'] !== null)
                ->values();
        }

        if ($rows->pluck('menu_key')->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'menus' => 'Menu yang sama tidak boleh diinput lebih dari satu kali pada jadwal yang sama.',
            ]);
        }

        return $rows->map(fn ($row) => collect($row)->except('menu_key')->all());
    }

    private function ensureDraftShortagePurchaseRequest(JadwalCatering $jadwalCatering, CateringMaterialRecapService $recapService): array
    {
        $items = $recapService->buildPurchaseRequestItems($jadwalCatering, PurchaseRequest::SOURCE_DRAFT_SHORTAGE);

        if ($items->isEmpty()) {
            return [
                'purchaseRequest' => null,
                'created' => false,
            ];
        }

        $purchaseRequest = PurchaseRequest::query()
            ->where('jadwal_catering_id', $jadwalCatering->id)
            ->where('source_context', PurchaseRequest::SOURCE_DRAFT_SHORTAGE)
            ->where('status', '!=', PurchaseRequest::STATUS_CANCELLED)
            ->latest('id')
            ->first();

        if ($purchaseRequest) {
            return [
                'purchaseRequest' => $purchaseRequest,
                'created' => false,
            ];
        }

        $purchaseRequest = PurchaseRequest::create([
            'jadwal_catering_id' => $jadwalCatering->id,
            'requested_by' => Auth::id(),
            'status' => PurchaseRequest::STATUS_OPEN,
            'source_context' => PurchaseRequest::SOURCE_DRAFT_SHORTAGE,
            'judul' => 'Purchase Request Kekurangan Bahan Jadwal #'.$jadwalCatering->id,
            'needed_at' => $jadwalCatering->tanggal,
            'notes' => 'Dibuat otomatis saat approval bahan catering karena stok belum mencukupi.',
            'total_items' => $items->count(),
            'total_shortage_qty' => (int) $items->sum('qty_shortage'),
        ]);

        $purchaseRequest->update([
            'nomor_pr' => sprintf('PR-%s-%04d', now()->format('Ymd'), $purchaseRequest->id),
        ]);

        foreach ($items as $item) {
            $purchaseRequest->items()->create([
                'barang_id' => $item['barang_id'],
                'nama_barang_manual' => $item['nama_barang_manual'],
                'qty_required' => $item['qty_required'],
                'qty_available' => $item['qty_available'],
                'qty_shortage' => $item['qty_shortage'],
                'qty_requested' => $item['qty_requested'],
                'satuan' => $item['satuan'],
                'reason' => $item['reason'],
            ]);
        }

        return [
            'purchaseRequest' => $purchaseRequest,
            'created' => true,
        ];
    }

    private function buildMaterialRecap(JadwalCatering $jadwalCatering): array
    {
        return app(CateringMaterialRecapService::class)->build($jadwalCatering);
    }

    private function ensureNoManualMaterialsBeforeStockReduction(Collection $materialRecap): void
    {
        $manualMaterials = $materialRecap
            ->filter(fn ($item) => (bool) ($item['is_manual'] ?? false))
            ->pluck('nama_barang')
            ->filter()
            ->take(3)
            ->values();

        if ($manualMaterials->isEmpty()) {
            return;
        }

        throw ValidationException::withMessages([
            'jadwal' => 'Masih ada bahan manual yang belum dipetakan ke master barang: '.$manualMaterials->implode(', ').'. Lengkapi mapping atau revisi approval sebelum konfirmasi stok.',
        ]);
    }

    private function tryAutoGenerateAiEstimate(
        JadwalCatering $jadwalCatering,
        CateringAiEstimateService $aiEstimateService
    ): array {
        try {
            $generatedMenus = $aiEstimateService->generate($jadwalCatering);
            $this->applyAiEstimateToSchedule($jadwalCatering, $generatedMenus);

            return [
                'success' => true,
                'message' => 'AI langsung membaca nama menu yang Anda ketik dan membuat estimasi bahan awal.',
            ];
        } catch (ValidationException $exception) {
            return [
                'success' => false,
                'message' => 'Jadwal tetap tersimpan, tetapi estimasi AI belum berhasil dibuat: '.collect($exception->errors())->flatten()->implode(' '),
            ];
        } catch (\Throwable $exception) {
            report($exception);

            return [
                'success' => false,
                'message' => 'Jadwal tetap tersimpan, tetapi estimasi AI gagal dijalankan. Anda masih bisa generate ulang dari halaman estimasi.',
            ];
        }
    }

    private function applyAiEstimateToSchedule(JadwalCatering $jadwalCatering, Collection $generatedMenus): void
    {
        DB::transaction(function () use ($jadwalCatering, $generatedMenus): void {
            $lockedSchedule = JadwalCatering::query()
                ->with([
                    'jadwalMenus.menu',
                    'jadwalMenus.bahans',
                ])
                ->lockForUpdate()
                ->findOrFail($jadwalCatering->id);

            abort_unless($lockedSchedule->isDraft(), 422, 'Jadwal ini tidak lagi berada pada status draft.');

            $menusById = $lockedSchedule->jadwalMenus->keyBy('id');

            foreach ($lockedSchedule->jadwalMenus as $jadwalMenu) {
                $jadwalMenu->bahans()->delete();
            }

            foreach ($generatedMenus as $menuData) {
                $jadwalMenu = $menusById->get((int) $menuData['jadwal_menu_id']);

                if (! $jadwalMenu) {
                    continue;
                }

                foreach ($menuData['ingredients'] as $ingredient) {
                    $jadwalMenu->bahans()->create([
                        'barang_id' => $ingredient['barang_id'],
                        'nama_barang_manual' => $ingredient['nama_barang_manual'],
                        'qty_estimasi' => $ingredient['qty_estimasi'],
                        'satuan' => $ingredient['satuan'],
                        'catatan' => $ingredient['catatan'] !== '' ? $ingredient['catatan'] : null,
                        'is_approved' => false,
                    ]);
                }
            }
        });
    }

    private function normalizeMenuName(?string $value): ?string
    {
        $normalized = Str::of((string) $value)->squish()->lower()->value();

        return $normalized !== '' ? $normalized : null;
    }

    private function resolveMasterMenuByName(?string $normalizedName, Collection $menusByNormalizedName): ?Menu
    {
        if ($normalizedName === null) {
            return null;
        }

        $matches = $menusByNormalizedName->get($normalizedName, collect());

        return $matches->count() === 1 ? $matches->first() : null;
    }
}
