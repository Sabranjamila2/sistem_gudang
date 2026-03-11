<?php

namespace App\Http\Controllers;

use App\Models\JadwalCatering;
use App\Models\JadwalCateringItem;
use App\Models\Barang;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;

class JadwalCateringController extends Controller
{
    /**
     * Tampilkan daftar jadwal catering.
     */
    public function index(Request $request)
    {
        $start = $request->input('start_date');
        $end = $request->input('end_date');

        $query = JadwalCatering::query();
        if ($start) {
            $query->whereDate('tanggal', '>=', $start);
        }
        if ($end) {
            $query->whereDate('tanggal', '<=', $end);
        }

        $jadwals = $query
            ->orderBy('tanggal')
            ->orderBy('sesi')
            ->paginate(10)
            ->withQueryString();

        return view('jadwal-catering.index', compact('jadwals'));
    }

    /**
     * Form tambah jadwal.
     */
    public function create()
    {
        return view('jadwal-catering.create');
    }

    /**
     * Simpan jadwal baru.
     */
    public function store(Request $request)
    {
        $validated = $this->validateData($request);
        JadwalCatering::create($validated);

        return redirect()->route('jadwal-catering.index')->with('success', 'Jadwal catering berhasil ditambahkan.');
    }

    /**
     * Detail jadwal.
     */
    public function show(JadwalCatering $jadwalCatering)
    {
        $jadwalCatering->load(['items.barang']);
        return view('jadwal-catering.show', compact('jadwalCatering'));
    }

    /**
     * Form edit jadwal.
     */
    public function edit(JadwalCatering $jadwalCatering)
    {
        return view('jadwal-catering.edit', compact('jadwalCatering'));
    }

    /**
     * Update jadwal.
     */
    public function update(Request $request, JadwalCatering $jadwalCatering)
    {
        $validated = $this->validateData($request);
        $jadwalCatering->update($validated);

        return redirect()->route('jadwal-catering.index')->with('success', 'Jadwal catering berhasil diperbarui.');
    }

    /**
     * Hapus jadwal.
     */
    public function destroy(JadwalCatering $jadwalCatering)
    {
        $jadwalCatering->delete();

        return redirect()->route('jadwal-catering.index')->with('success', 'Jadwal catering berhasil dihapus.');
    }

    /**
     * Form estimasi kebutuhan (untuk petugas gudang).
     */
    public function estimasi(JadwalCatering $jadwalCatering)
    {
        return view('jadwal-catering.estimasi', compact('jadwalCatering'));
    }

    /**
     * Simpan estimasi kebutuhan (hanya bidang kebutuhan_bahan dan catatan).
     */
    public function updateEstimasi(Request $request, JadwalCatering $jadwalCatering)
    {
        $data = $request->validate([
            'kebutuhan_bahan' => ['nullable', 'string'],
            'catatan' => ['nullable', 'string'],
        ]);

        $jadwalCatering->update($data);

        return redirect()->route('jadwal-catering.show', $jadwalCatering->id)->with('success', 'Estimasi kebutuhan berhasil disimpan.');
    }

    /**
     * Form tambah pemakaian bahan (barang keluar) per jadwal.
     */
    public function addItem(JadwalCatering $jadwalCatering, Request $request)
    {
        $barangs = Barang::orderBy('nama_barang')->get(['id','nama_barang','stok','satuan','kategori']);
        return view('jadwal-catering.add-item', compact('jadwalCatering', 'barangs'));
    }

    /**
     * Simpan pemakaian bahan: kurangi stok dan catat movement out.
     */
    public function storeItem(JadwalCatering $jadwalCatering, Request $request)
    {
        $validated = $request->validate([
            'barang_id' => ['required', 'exists:barangs,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        $barang = Barang::findOrFail($validated['barang_id']);
        $before = (int) $barang->stok;
        $qty = (int) $validated['quantity'];

        if ($qty > $before) {
            return back()->withErrors(['quantity' => 'Jumlah keluar melebihi stok tersedia.'])->withInput();
        }

        $after = $before - $qty;

        // Update stok barang
        $barang->update(['stok' => $after]);

        $occurredAt = $validated['occurred_at']
            ? Carbon::parse($validated['occurred_at'])
            : now();

        // Catat movement stok
        StockMovement::create([
            'barang_id' => $barang->id,
            'type' => 'out',
            'quantity' => $qty,
            'before_stock' => $before,
            'after_stock' => $after,
            'reference' => 'Jadwal Catering #' . $jadwalCatering->id,
            'notes' => $validated['notes'] ?? ('Menu: ' . $jadwalCatering->menu),
            'occurred_at' => $occurredAt,
            'created_by' => Auth::id(),
        ]);

        // Simpan ke tabel pemakaian per jadwal
        JadwalCateringItem::create([
            'jadwal_catering_id' => $jadwalCatering->id,
            'barang_id' => $barang->id,
            'quantity' => $qty,
            'notes' => $validated['notes'] ?? null,
            'occurred_at' => $occurredAt,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('jadwal-catering.show', $jadwalCatering->id)->with('success', 'Pemakaian bahan berhasil dicatat dan stok berkurang.');
    }

    /**
     * Validasi data input jadwal.
     */
    private function validateData(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date'],
            'sesi' => ['required', 'string', 'max:100'],
            'menu' => ['required', 'string', 'max:255'],
            'porsi' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string'],
            'kebutuhan_bahan' => ['nullable', 'string'],
        ]);
    }
}
