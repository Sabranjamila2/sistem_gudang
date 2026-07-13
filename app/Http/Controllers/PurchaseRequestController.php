<?php

namespace App\Http\Controllers;

use App\Exports\PurchaseRequestExport;
use App\Models\JadwalCatering;
use App\Models\PurchaseRequest;
use App\Models\Barang;
use App\Models\StockMovement;
use App\Services\CateringMaterialRecapService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class PurchaseRequestController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:view-purchase-requests')->only(['index', 'show', 'updateCosts', 'exportPdf', 'exportExcel']);
        $this->middleware('can:manage-purchase-requests')->only(['create', 'store', 'storeFromCatering', 'update']);
    }

    public function index(Request $request)
    {
        $query = trim((string) $request->get('q', ''));
        $status = $request->get('status');
        $source = $request->get('source');

        $summary = [
            'total' => PurchaseRequest::count(),
            'open' => PurchaseRequest::where('status', PurchaseRequest::STATUS_OPEN)->count(),
            'ordered' => PurchaseRequest::where('status', PurchaseRequest::STATUS_ORDERED)->count(),
            'completed' => PurchaseRequest::where('status', PurchaseRequest::STATUS_COMPLETED)->count(),
        ];

        $purchaseRequests = PurchaseRequest::query()
            ->with(['jadwalCatering:id,tanggal,sesi', 'requester:id,name'])
            ->withCount('items')
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($subQuery) use ($query) {
                    $subQuery->where('nomor_pr', 'like', "%{$query}%")
                        ->orWhere('judul', 'like', "%{$query}%");
                });
            })
            ->when($status !== null && $status !== '', function ($builder) use ($status) {
                $builder->where('status', $status);
            })
            ->when($source !== null && $source !== '', function ($builder) use ($source) {
                $builder->where('source_context', $source);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('purchase-requests.index', [
            'purchaseRequests' => $purchaseRequests,
            'statuses' => PurchaseRequest::STATUSES,
            'sources' => PurchaseRequest::SOURCES,
            'summary' => $summary,
        ]);
    }

    public function show(PurchaseRequest $purchaseRequest)
    {
        $purchaseRequest->load([
            'jadwalCatering:id,tanggal,sesi,lokasi_pengiriman,status,porsi',
            'jadwalCatering.jadwalMenus.menu:id,nama_menu',
            'requester:id,name',
            'items.barang',
        ]);

        return view('purchase-requests.show', [
            'purchaseRequest' => $purchaseRequest,
            'statuses' => PurchaseRequest::STATUSES,
            'supportsQtyReceived' => Schema::hasColumn('purchase_request_items', 'qty_received'),
            'supportsPricing' => $this->supportsPricing(),
        ]);
    }

    public function exportPdf(PurchaseRequest $purchaseRequest)
    {
        $purchaseRequest->load(['requester:id,name', 'jadwalCatering:id,tanggal,sesi,lokasi_pengiriman', 'items.barang']);
        $groupedItems = $this->groupPurchaseRequestItemsByCategory($purchaseRequest);
        $filename = $this->exportFilename($purchaseRequest, 'pdf');

        return Pdf::loadView('purchase-requests.pdf', [
            'purchaseRequest' => $purchaseRequest,
            'groupedItems' => $groupedItems,
        ])->setPaper('a4', 'landscape')->download($filename);
    }

    public function exportExcel(PurchaseRequest $purchaseRequest)
    {
        $purchaseRequest->load(['items.barang']);

        return Excel::download(
            new PurchaseRequestExport($purchaseRequest),
            $this->exportFilename($purchaseRequest, 'xlsx'),
        );
    }

    public function create()
    {
        $supportsManualItems = Schema::hasColumn('purchase_request_items', 'nama_barang_manual');
        $barangs = Barang::query()
            ->orderBy('kode_barang')
            ->orderBy('nama_barang')
            ->get(['id', 'kode_barang', 'nama_barang', 'stok', 'satuan', 'kategori']);

        return view('purchase-requests.create', [
            'barangs' => $barangs,
            'supportsManualItems' => $supportsManualItems,
            'supportsPricing' => $this->supportsPricing(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'needed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['nullable', Rule::exists('barangs', 'id')->whereNull('deleted_at')],
            'items.*.nama_barang_manual' => ['nullable', 'string', 'max:150'],
            'items.*.qty_requested' => ['required', 'integer', 'min:1'],
            'items.*.estimated_unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.actual_unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.satuan' => ['nullable', 'string', 'max:30'],
            'items.*.reason' => ['nullable', 'string', 'max:255'],
        ]);

        $supportsManualItems = Schema::hasColumn('purchase_request_items', 'nama_barang_manual');
        $supportsPricing = $this->supportsPricing();

        $items = collect($validated['items'])
            ->map(function (array $item): array {
                $barangId = $item['barang_id'] ?? null;
                $manualName = trim((string) ($item['nama_barang_manual'] ?? ''));

                return [
                    'barang_id' => $barangId !== null && $barangId !== '' ? (int) $barangId : null,
                    'nama_barang_manual' => $manualName !== '' ? $manualName : null,
                    'qty_requested' => (int) $item['qty_requested'],
                    'estimated_unit_price' => $this->nullableDecimal($item['estimated_unit_price'] ?? null),
                    'actual_unit_price' => $this->nullableDecimal($item['actual_unit_price'] ?? null),
                    'satuan' => trim((string) ($item['satuan'] ?? '')) ?: null,
                    'reason' => trim((string) ($item['reason'] ?? '')) ?: null,
                ];
            })
            ->filter(fn (array $item): bool => $item['barang_id'] !== null || $item['nama_barang_manual'] !== null)
            ->values();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Isi minimal satu barang, dari master barang atau nama barang manual.',
            ]);
        }

        if (! $supportsManualItems && $items->contains(fn (array $item): bool => $item['barang_id'] === null)) {
            throw ValidationException::withMessages([
                'items' => 'Database belum mendukung item manual. Pilih barang dari master barang, atau jalankan migrasi database terlebih dahulu.',
            ]);
        }

        $barangById = Barang::withTrashed()
            ->whereIn('id', $items->pluck('barang_id')->filter()->all())
            ->get()
            ->keyBy('id');

        $purchaseRequest = DB::transaction(function () use ($validated, $items, $barangById, $supportsManualItems, $supportsPricing): PurchaseRequest {
            $purchaseRequest = PurchaseRequest::create([
                'jadwal_catering_id' => null,
                'requested_by' => Auth::id(),
                'status' => PurchaseRequest::STATUS_OPEN,
                'source_context' => PurchaseRequest::SOURCE_MANUAL,
                'judul' => $validated['judul'],
                'needed_at' => $validated['needed_at'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'total_items' => $items->count(),
                'total_shortage_qty' => (int) $items->sum('qty_requested'),
            ]);

            $purchaseRequest->update([
                'nomor_pr' => sprintf('PO-%s-%04d', now()->format('Ymd'), $purchaseRequest->id),
            ]);

            foreach ($items as $item) {
                $barang = $item['barang_id'] !== null ? $barangById->get($item['barang_id']) : null;
                $qtyRequested = (int) $item['qty_requested'];

                $itemData = [
                    'barang_id' => $item['barang_id'],
                    'qty_required' => $qtyRequested,
                    'qty_available' => $barang ? (int) $barang->stok : 0,
                    'qty_shortage' => $qtyRequested,
                    'qty_requested' => $qtyRequested,
                    'satuan' => $item['satuan'] ?: $barang?->satuan,
                    'reason' => $item['reason'] ?: 'PO manual',
                ];

                if ($supportsManualItems) {
                    $itemData['nama_barang_manual'] = $item['barang_id'] === null ? $item['nama_barang_manual'] : null;
                }

                if ($supportsPricing) {
                    $itemData['estimated_unit_price'] = $item['estimated_unit_price'];
                    $itemData['actual_unit_price'] = $item['actual_unit_price'];
                }

                $purchaseRequest->items()->create($itemData);
            }

            return $purchaseRequest;
        });

        return redirect()
            ->route('purchase-requests.show', $purchaseRequest)
            ->with('success', 'PO manual berhasil dibuat.');
    }

    public function storeFromCatering(
        Request $request,
        JadwalCatering $jadwalCatering,
        CateringMaterialRecapService $recapService
    ) {
        $validated = $request->validate([
            'mode' => ['required', Rule::in(PurchaseRequest::SOURCES)],
        ]);

        $mode = $validated['mode'];

        $existingPurchaseRequest = $this->findBlockingPurchaseRequest($jadwalCatering->id, $mode);

        if ($existingPurchaseRequest) {
            return redirect()
                ->route('purchase-requests.show', $existingPurchaseRequest)
                ->with('success', 'Purchase request untuk jadwal dan jenis shortage ini sudah ada dan masih berlaku. Sistem membuka data yang sudah ada.');
        }

        try {
            $result = DB::transaction(function () use ($jadwalCatering, $mode, $recapService) {
                $lockedSchedule = JadwalCatering::query()
                    ->lockForUpdate()
                    ->findOrFail($jadwalCatering->id);

                $this->ensurePurchaseRequestModeAllowed($lockedSchedule, $mode);

                $existingPurchaseRequest = $this->findBlockingPurchaseRequest($lockedSchedule->id, $mode);

                if ($existingPurchaseRequest) {
                    return [
                        'purchaseRequest' => $existingPurchaseRequest,
                        'created' => false,
                    ];
                }

                $items = $recapService->buildPurchaseRequestItems($lockedSchedule, $mode);

                if ($items->isEmpty()) {
                    throw ValidationException::withMessages([
                        'purchase_request' => 'Tidak ada bahan yang kurang untuk dibuatkan purchase request.',
                    ]);
                }

                return [
                    'purchaseRequest' => $this->createPurchaseRequestFromCatering($lockedSchedule, $mode, $items),
                    'created' => true,
                ];
            });
        } catch (QueryException $exception) {
            if (! $this->isDuplicateScheduleSourceException($exception)) {
                throw $exception;
            }

            $existingPurchaseRequest = $this->findBlockingPurchaseRequest($jadwalCatering->id, $mode);

            if (! $existingPurchaseRequest) {
                throw $exception;
            }

            $result = [
                'purchaseRequest' => $existingPurchaseRequest,
                'created' => false,
            ];
        }

        return redirect()
            ->route('purchase-requests.show', $result['purchaseRequest'])
            ->with(
                'success',
                $result['created']
                    ? 'Purchase request berhasil dibuat dari bahan yang kekurangan stok.'
                    : 'Purchase request untuk jadwal dan jenis shortage ini sudah ada dan masih berlaku. Sistem membuka data yang sudah ada.'
            );
    }

    public function update(Request $request, PurchaseRequest $purchaseRequest)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(PurchaseRequest::STATUSES)],
            'notes' => ['nullable', 'string'],
            'received_quantities' => ['nullable', 'array'],
            'received_quantities.*' => ['nullable', 'integer', 'min:0'],
        ]);

        if (
            $purchaseRequest->jadwal_catering_id !== null
            && $validated['status'] !== PurchaseRequest::STATUS_CANCELLED
        ) {
            $blockingPurchaseRequest = $this->findBlockingPurchaseRequest(
                $purchaseRequest->jadwal_catering_id,
                $purchaseRequest->source_context,
                $purchaseRequest->id,
            );

            if ($blockingPurchaseRequest) {
                throw ValidationException::withMessages([
                    'status' => 'Masih ada purchase request lain yang aktif/selesai untuk jadwal dan jenis shortage yang sama. Batalkan PR tersebut terlebih dahulu jika ingin mengaktifkan ulang yang ini.',
                ]);
            }
        }

        DB::transaction(function () use ($purchaseRequest, $validated): void {
            $lockedPurchaseRequest = PurchaseRequest::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($purchaseRequest->id);

            $previousStatus = $lockedPurchaseRequest->status;

            $lockedPurchaseRequest->update([
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            if (
                $previousStatus !== PurchaseRequest::STATUS_COMPLETED
                && $validated['status'] === PurchaseRequest::STATUS_COMPLETED
            ) {
                $this->storeReceivedQuantities($lockedPurchaseRequest, $validated['received_quantities'] ?? []);
                $this->receivePurchaseRequestStock($lockedPurchaseRequest);
            }
        });

        return redirect()
            ->route('purchase-requests.show', $purchaseRequest)
            ->with('success', $validated['status'] === PurchaseRequest::STATUS_COMPLETED
                ? 'Status purchase request berhasil diperbarui dan stok barang otomatis ditambahkan.'
                : 'Status purchase request berhasil diperbarui.');
    }

    public function updateCosts(Request $request, PurchaseRequest $purchaseRequest)
    {
        if (! $this->supportsPricing()) {
            throw ValidationException::withMessages([
                'prices' => 'Database belum mendukung kolom harga. Jalankan migration terlebih dahulu.',
            ]);
        }

        $validated = $request->validate([
            'estimated_unit_prices' => ['nullable', 'array'],
            'estimated_unit_prices.*' => ['nullable', 'numeric', 'min:0'],
            'actual_unit_prices' => ['nullable', 'array'],
            'actual_unit_prices.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $purchaseRequest->loadMissing('items');

        DB::transaction(function () use ($purchaseRequest, $validated): void {
            foreach ($purchaseRequest->items as $item) {
                $item->update([
                    'estimated_unit_price' => $this->nullableDecimal($validated['estimated_unit_prices'][$item->id] ?? null),
                    'actual_unit_price' => $this->nullableDecimal($validated['actual_unit_prices'][$item->id] ?? null),
                ]);
            }
        });

        return redirect()
            ->route('purchase-requests.show', $purchaseRequest)
            ->with('success', 'Harga estimasi dan harga sebenarnya berhasil disimpan.');
    }

    private function receivePurchaseRequestStock(PurchaseRequest $purchaseRequest): void
    {
        $purchaseRequest->loadMissing('items');
        $supportsQtyReceived = Schema::hasColumn('purchase_request_items', 'qty_received');

        foreach ($purchaseRequest->items as $item) {
            $quantity = $supportsQtyReceived
                ? (int) ($item->qty_received ?? $item->qty_requested)
                : (int) $item->qty_requested;

            if ($item->barang_id === null || $quantity <= 0) {
                continue;
            }

            $reference = ($purchaseRequest->nomor_pr ?: 'PR-'.$purchaseRequest->id).' / item #'.$item->id;

            if (StockMovement::query()->where('type', 'in')->where('reference', $reference)->exists()) {
                continue;
            }

            $barang = Barang::query()->lockForUpdate()->find($item->barang_id);

            if (! $barang) {
                continue;
            }

            $before = (int) $barang->stok;
            $after = $before + $quantity;

            $barang->update(['stok' => $after]);

            StockMovement::create([
                'barang_id' => $barang->id,
                'type' => 'in',
                'quantity' => $quantity,
                'before_stock' => $before,
                'after_stock' => $after,
                'reference' => $reference,
                'notes' => 'Stok masuk otomatis saat PO diselesaikan.',
                'occurred_at' => now(),
                'created_by' => Auth::id(),
            ]);
        }
    }

    private function groupPurchaseRequestItemsByCategory(PurchaseRequest $purchaseRequest): Collection
    {
        return $purchaseRequest->items
            ->sortBy(fn ($item) => [$item->barang?->kategori ?: 'Manual / Tanpa Kategori', $item->itemName()])
            ->groupBy(fn ($item) => $item->barang?->kategori ?: 'Manual / Tanpa Kategori');
    }

    private function exportFilename(PurchaseRequest $purchaseRequest, string $extension): string
    {
        $number = preg_replace('/[^A-Za-z0-9\-]/', '-', (string) ($purchaseRequest->nomor_pr ?: 'PO-'.$purchaseRequest->id));

        return strtolower($number).'.'.$extension;
    }

    private function supportsPricing(): bool
    {
        return Schema::hasColumn('purchase_request_items', 'estimated_unit_price')
            && Schema::hasColumn('purchase_request_items', 'actual_unit_price');
    }

    private function nullableDecimal(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function storeReceivedQuantities(PurchaseRequest $purchaseRequest, array $receivedQuantities): void
    {
        if (! Schema::hasColumn('purchase_request_items', 'qty_received')) {
            return;
        }

        $purchaseRequest->loadMissing('items');

        foreach ($purchaseRequest->items as $item) {
            $received = array_key_exists($item->id, $receivedQuantities)
                ? (int) $receivedQuantities[$item->id]
                : (int) $item->qty_requested;

            $item->update(['qty_received' => max(0, $received)]);
        }

        $purchaseRequest->load('items');
    }

    private function ensurePurchaseRequestModeAllowed(JadwalCatering $jadwalCatering, string $mode): void
    {
        if (
            $mode === PurchaseRequest::SOURCE_DRAFT_SHORTAGE
            && ! ($jadwalCatering->isDraft() || $jadwalCatering->isPendingApproval() || $jadwalCatering->isApproved())
        ) {
            throw ValidationException::withMessages([
                'purchase_request' => 'Purchase request kekurangan stok awal hanya bisa dibuat sebelum jadwal dikonfirmasi.',
            ]);
        }

        if ($mode === PurchaseRequest::SOURCE_ADJUSTMENT_SHORTAGE && ! $jadwalCatering->isConfirmed()) {
            throw ValidationException::withMessages([
                'purchase_request' => 'Purchase request penyesuaian hanya bisa dibuat saat jadwal confirmed.',
            ]);
        }
    }

    private function findBlockingPurchaseRequest(int $jadwalCateringId, string $mode, ?int $ignoreId = null): ?PurchaseRequest
    {
        return PurchaseRequest::query()
            ->where('jadwal_catering_id', $jadwalCateringId)
            ->where('source_context', $mode)
            ->where('status', '!=', PurchaseRequest::STATUS_CANCELLED)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->latest('id')
            ->first();
    }

    private function createPurchaseRequestFromCatering(
        JadwalCatering $jadwalCatering,
        string $mode,
        Collection $items
    ): PurchaseRequest {
        $title = $mode === PurchaseRequest::SOURCE_DRAFT_SHORTAGE
            ? 'Purchase Request Kekurangan Bahan Jadwal #'.$jadwalCatering->id
            : 'Purchase Request Penyesuaian Bahan Jadwal #'.$jadwalCatering->id;

        $purchaseRequest = PurchaseRequest::create([
            'jadwal_catering_id' => $jadwalCatering->id,
            'requested_by' => Auth::id(),
            'status' => PurchaseRequest::STATUS_OPEN,
            'source_context' => $mode,
            'judul' => $title,
            'needed_at' => $jadwalCatering->tanggal,
            'notes' => $mode === PurchaseRequest::SOURCE_DRAFT_SHORTAGE
                ? 'Dibuat dari shortage estimasi bahan catering sebelum konfirmasi jadwal.'
                : 'Dibuat dari shortage tambahan stok saat penyesuaian realisasi bahan catering.',
            'total_items' => $items->count(),
            'total_shortage_qty' => (int) $items->sum('qty_shortage'),
        ]);

        $purchaseRequest->update([
            'nomor_pr' => sprintf('PR-%s-%04d', now()->format('Ymd'), $purchaseRequest->id),
        ]);

        $supportsManualItems = Schema::hasColumn('purchase_request_items', 'nama_barang_manual');

        foreach ($items as $item) {
            $itemData = [
                'barang_id' => $item['barang_id'],
                'qty_required' => $item['qty_required'],
                'qty_available' => $item['qty_available'],
                'qty_shortage' => $item['qty_shortage'],
                'qty_requested' => $item['qty_requested'],
                'satuan' => $item['satuan'],
                'reason' => $item['reason'],
            ];

            if ($supportsManualItems) {
                $itemData['nama_barang_manual'] = $item['nama_barang_manual'];
            }

            $purchaseRequest->items()->create($itemData);
        }

        return $purchaseRequest;
    }

    private function isDuplicateScheduleSourceException(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $driverCode = (string) ($exception->errorInfo[1] ?? '');
        $message = strtolower($exception->getMessage());

        return in_array($sqlState, ['23000', '23505'], true)
            || $driverCode === '1062'
            || str_contains($message, 'purchase_requests_active_schedule_source_unique')
            || str_contains($message, 'unique constraint failed: purchase_requests.jadwal_catering_id, purchase_requests.active_source_context');
    }
}
