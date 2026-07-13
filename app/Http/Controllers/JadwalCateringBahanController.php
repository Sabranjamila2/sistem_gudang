<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\JadwalCatering;
use App\Models\JadwalCateringBahan;
use App\Models\JadwalCateringMenu;
use App\Models\PurchaseRequest;
use App\Services\CateringMaterialRecapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JadwalCateringBahanController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:estimate-catering')->except(['mapToMasterBarang']);
    }

    public function create(JadwalCatering $jadwalCatering, JadwalCateringMenu $jadwalCateringMenu)
    {
        $this->ensureBelongsToSchedule($jadwalCatering, $jadwalCateringMenu);
        $this->ensureCanManageMaterials($jadwalCatering);

        $barangs = Barang::orderBy('kode_barang')
            ->orderBy('nama_barang')
            ->get(['id', 'kode_barang', 'nama_barang', 'stok', 'satuan', 'kategori']);

        return view('jadwal-catering/bahan-create', compact('jadwalCatering', 'jadwalCateringMenu', 'barangs'));
    }

    public function store(Request $request, JadwalCatering $jadwalCatering, JadwalCateringMenu $jadwalCateringMenu)
    {
        $this->ensureBelongsToSchedule($jadwalCatering, $jadwalCateringMenu);
        $this->ensureCanManageMaterials($jadwalCatering);
        $this->ensureDraft($jadwalCatering);

        $validatedData = $this->validateDraftMaterial($request, $jadwalCateringMenu);

        $jadwalCateringMenu->bahans()->create($validatedData);

        return redirect()->route('jadwal-catering.estimasi', $jadwalCatering)->with('success', 'Bahan estimasi berhasil ditambahkan.');
    }

    public function edit(JadwalCatering $jadwalCatering, JadwalCateringMenu $jadwalCateringMenu, JadwalCateringBahan $jadwalCateringBahan)
    {
        $this->ensureBelongsToSchedule($jadwalCatering, $jadwalCateringMenu);
        $this->ensureBelongsToMenu($jadwalCateringMenu, $jadwalCateringBahan);
        $this->ensureCanManageMaterials($jadwalCatering);

        $barangs = Barang::orderBy('kode_barang')
            ->orderBy('nama_barang')
            ->get(['id', 'kode_barang', 'nama_barang', 'stok', 'satuan', 'kategori']);

        return view('jadwal-catering/bahan-edit', compact('jadwalCatering', 'jadwalCateringMenu', 'jadwalCateringBahan', 'barangs'));
    }

    public function update(Request $request, JadwalCatering $jadwalCatering, JadwalCateringMenu $jadwalCateringMenu, JadwalCateringBahan $jadwalCateringBahan)
    {
        $this->ensureBelongsToSchedule($jadwalCatering, $jadwalCateringMenu);
        $this->ensureBelongsToMenu($jadwalCateringMenu, $jadwalCateringBahan);
        $this->ensureCanManageMaterials($jadwalCatering);

        if ($jadwalCatering->isDraft()) {
            $validatedData = $this->validateDraftMaterial($request, $jadwalCateringMenu, $jadwalCateringBahan);

            $jadwalCateringBahan->update($validatedData);

            return redirect()->route('jadwal-catering.estimasi', $jadwalCatering)->with('success', 'Bahan estimasi berhasil diperbarui.');
        }

        $validatedData = $request->validate([
            'qty_realisasi' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string'],
        ]);

        $jadwalCateringBahan->update($validatedData);

        return redirect()->route('jadwal-catering.estimasi', $jadwalCatering)->with('success', 'Qty realisasi bahan berhasil diperbarui.');
    }

    public function destroy(JadwalCatering $jadwalCatering, JadwalCateringMenu $jadwalCateringMenu, JadwalCateringBahan $jadwalCateringBahan)
    {
        $this->ensureBelongsToSchedule($jadwalCatering, $jadwalCateringMenu);
        $this->ensureBelongsToMenu($jadwalCateringMenu, $jadwalCateringBahan);
        $this->ensureCanManageMaterials($jadwalCatering);
        $this->ensureDraft($jadwalCatering);

        $jadwalCateringBahan->delete();

        return redirect()->route('jadwal-catering.estimasi', $jadwalCatering)->with('success', 'Bahan estimasi berhasil dihapus.');
    }

    public function mapToMasterBarang(
        Request $request,
        JadwalCatering $jadwalCatering,
        JadwalCateringMenu $jadwalCateringMenu,
        JadwalCateringBahan $jadwalCateringBahan,
        CateringMaterialRecapService $recapService
    ) {
        $this->ensureBelongsToSchedule($jadwalCatering, $jadwalCateringMenu);
        $this->ensureBelongsToMenu($jadwalCateringMenu, $jadwalCateringBahan);
        $this->ensureUserCanMap($request);
        $this->ensureCanMapMaterials($jadwalCatering);

        $validated = $request->validate([
            'barang_id' => ['required', Rule::exists('barangs', 'id')->whereNull('deleted_at')],
        ]);

        $syncResult = DB::transaction(function () use (
            $jadwalCatering,
            $jadwalCateringMenu,
            $jadwalCateringBahan,
            $validated,
            $recapService
        ): ?string {
            $lockedSchedule = JadwalCatering::query()
                ->lockForUpdate()
                ->findOrFail($jadwalCatering->id);

            $this->ensureCanMapMaterials($lockedSchedule);

            $lockedMenu = JadwalCateringMenu::query()
                ->whereKey($jadwalCateringMenu->id)
                ->where('jadwal_catering_id', $lockedSchedule->id)
                ->firstOrFail();

            $lockedBahan = JadwalCateringBahan::query()
                ->whereKey($jadwalCateringBahan->id)
                ->where('jadwal_catering_menu_id', $lockedMenu->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedBahan->isManualItem()) {
                throw ValidationException::withMessages([
                    'barang_id' => 'Bahan ini sudah terhubung ke master barang.',
                ]);
            }

            $barang = Barang::query()
                ->whereKey((int) $validated['barang_id'])
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->firstOrFail();

            $hasDuplicate = JadwalCateringBahan::query()
                ->where('jadwal_catering_menu_id', $lockedMenu->id)
                ->whereKeyNot($lockedBahan->id)
                ->where('barang_id', $barang->id)
                ->exists();

            if ($hasDuplicate) {
                throw ValidationException::withMessages([
                    'barang_id' => 'Barang master tersebut sudah dipakai pada menu ini. Edit bahan yang sudah ada atau pilih barang lain.',
                ]);
            }

            $lockedBahan->update([
                'barang_id' => $barang->id,
                'nama_barang_manual' => null,
                'satuan' => $lockedBahan->satuan ?: $barang->satuan,
            ]);

            $lockedSchedule->load([
                'jadwalMenus.menu',
                'jadwalMenus.bahans.barang',
            ]);

            return $this->syncOpenDraftShortagePurchaseRequest($lockedSchedule, $recapService);
        });

        $message = 'Mapping bahan manual berhasil disimpan ke master barang.';

        if ($syncResult === 'updated') {
            $message .= ' Purchase request shortage yang masih open ikut diperbarui.';
        } elseif ($syncResult === 'cancelled') {
            $message .= ' Purchase request shortage yang masih open dibatalkan otomatis karena sudah tidak dibutuhkan.';
        }

        return redirect()
            ->to(route('jadwal-catering.estimasi', $jadwalCatering).'#bahan-'.$jadwalCateringBahan->id)
            ->with('success', $message);
    }

    private function ensureBelongsToSchedule(JadwalCatering $jadwalCatering, JadwalCateringMenu $jadwalCateringMenu): void
    {
        abort_unless($jadwalCateringMenu->jadwal_catering_id === $jadwalCatering->id, 404);
    }

    private function ensureBelongsToMenu(JadwalCateringMenu $jadwalCateringMenu, JadwalCateringBahan $jadwalCateringBahan): void
    {
        abort_unless($jadwalCateringBahan->jadwal_catering_menu_id === $jadwalCateringMenu->id, 404);
    }

    private function ensureDraft(JadwalCatering $jadwalCatering): void
    {
        abort_unless($jadwalCatering->isDraft(), 422, 'Bahan estimasi hanya bisa diubah saat jadwal masih draft.');
    }

    private function ensureCanManageMaterials(JadwalCatering $jadwalCatering): void
    {
        abort_unless($jadwalCatering->isDraft() || $jadwalCatering->isConfirmed(), 422, 'Bahan hanya bisa diubah saat jadwal masih draft atau confirmed.');
    }

    private function ensureCanMapMaterials(JadwalCatering $jadwalCatering): void
    {
        abort_unless(
            $jadwalCatering->isDraft() || $jadwalCatering->isPendingApproval() || $jadwalCatering->isApproved(),
            422,
            'Mapping bahan manual hanya bisa dilakukan sebelum jadwal dikonfirmasi.'
        );
    }

    private function ensureUserCanMap(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user && ($user->can('estimate-catering') || $user->can('confirm-catering')),
            403
        );
    }

    private function validateDraftMaterial(
        Request $request,
        JadwalCateringMenu $jadwalCateringMenu,
        ?JadwalCateringBahan $currentBahan = null
    ): array {
        $validated = $request->validate([
            'barang_id' => ['nullable', Rule::exists('barangs', 'id')->whereNull('deleted_at')],
            'nama_barang_manual' => ['nullable', 'string', 'max:150'],
            'qty_estimasi' => ['required', 'integer', 'min:1'],
            'satuan' => ['nullable', 'string', 'max:30'],
            'catatan' => ['nullable', 'string'],
        ]);

        $barangId = $validated['barang_id'] !== null && $validated['barang_id'] !== ''
            ? (int) $validated['barang_id']
            : null;
        $manualName = trim((string) ($validated['nama_barang_manual'] ?? ''));
        $normalizedManualName = JadwalCateringBahan::normalizeManualName($manualName);

        if ($barangId === null && $normalizedManualName === null) {
            throw ValidationException::withMessages([
                'barang_id' => 'Pilih barang master atau isi nama bahan manual.',
            ]);
        }

        $hasDuplicate = $jadwalCateringMenu->bahans()
            ->when($currentBahan !== null, fn ($query) => $query->whereKeyNot($currentBahan->id))
            ->get(['id', 'barang_id', 'nama_barang_manual'])
            ->contains(function (JadwalCateringBahan $existingBahan) use ($barangId, $normalizedManualName) {
                if ($barangId !== null) {
                    return (int) $existingBahan->barang_id === $barangId;
                }

                return $existingBahan->barang_id === null
                    && $existingBahan->normalizedManualName() === $normalizedManualName;
            });

        if ($hasDuplicate) {
            throw ValidationException::withMessages([
                $barangId !== null ? 'barang_id' : 'nama_barang_manual' => 'Bahan yang sama sudah ada di menu ini.',
            ]);
        }

        $validated['barang_id'] = $barangId;
        $validated['nama_barang_manual'] = $barangId !== null ? null : ($manualName !== '' ? $manualName : null);

        return $validated;
    }

    private function syncOpenDraftShortagePurchaseRequest(
        JadwalCatering $jadwalCatering,
        CateringMaterialRecapService $recapService
    ): ?string {
        $purchaseRequest = PurchaseRequest::query()
            ->where('jadwal_catering_id', $jadwalCatering->id)
            ->where('source_context', PurchaseRequest::SOURCE_DRAFT_SHORTAGE)
            ->where('status', PurchaseRequest::STATUS_OPEN)
            ->lockForUpdate()
            ->latest('id')
            ->first();

        if (! $purchaseRequest) {
            return null;
        }

        $items = $recapService->buildPurchaseRequestItems($jadwalCatering, PurchaseRequest::SOURCE_DRAFT_SHORTAGE);

        $purchaseRequest->items()->delete();

        if ($items->isEmpty()) {
            $purchaseRequest->update([
                'status' => PurchaseRequest::STATUS_CANCELLED,
                'total_items' => 0,
                'total_shortage_qty' => 0,
                'notes' => $this->appendSystemNote(
                    $purchaseRequest->notes,
                    'Dibatalkan otomatis karena shortage bahan catering sudah terselesaikan setelah mapping ke master barang.'
                ),
            ]);

            return 'cancelled';
        }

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

        $purchaseRequest->update([
            'total_items' => $items->count(),
            'total_shortage_qty' => (int) $items->sum('qty_shortage'),
        ]);

        return 'updated';
    }

    private function appendSystemNote(?string $existingNotes, string $message): string
    {
        $existingNotes = trim((string) $existingNotes);

        return $existingNotes !== ''
            ? $existingNotes."\n\n".$message
            : $message;
    }
}
