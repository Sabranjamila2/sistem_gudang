<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockMovement;
use App\Support\BarangCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// PASTIKAN 'extends Controller' ADA DI BAWAH INI
class BarangController extends Controller
{
    /**
     * Ini adalah fungsi construct yang benar
     */
    public function __construct()
    {
        $this->middleware('can:manage-barang')->except(['index', 'show']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $query = request()->get('q');
        $category = request()->get('category');
        $status = request()->get('status'); // low | near_expiry
        $nearDays = 14;

        $q = Barang::query();

        if ($query) {
            $q->where(function ($w) use ($query) {
                $w->where('nama_barang', 'like', "%{$query}%")
                    ->orWhere('kode_barang', 'like', "%{$query}%")
                    ->orWhere('kategori', 'like', "%{$query}%");
            });
        }

        if ($category !== null && $category !== '') {
            if ($category === '__none__') {
                $q->where(function ($w) {
                    $w->whereNull('kategori')->orWhere('kategori', '');
                });
            } else {
                $q->where('kategori', $category);
            }
        }

        if ($status === 'low') {
            $q->whereColumn('stok', '<=', 'min_stock');
        } elseif ($status === 'near_expiry') {
            $today = now()->startOfDay()->toDateString();
            $end = now()->startOfDay()->addDays($nearDays)->toDateString();
            $q->whereNotNull('expiry_date')->whereBetween('expiry_date', [$today, $end]);
        }

        $barangs = $q->latest()->paginate(10)->withQueryString();

        $categories = BarangCategory::options();

        return view('barang.index', compact('barangs', 'categories', 'nearDays'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = BarangCategory::options();

        return view('barang.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'kode_barang' => ['required', 'string', 'max:50', Rule::unique('barangs', 'kode_barang')],
            'nama_barang' => 'required|string|max:100',
            'kategori'    => ['required', 'string', Rule::in(BarangCategory::options())],
            'stok'        => 'required|integer|min:0',
            'min_stock'   => 'required|integer|min:0',
            'satuan'      => 'nullable|string|max:20',
            'expiry_date' => 'nullable|date',
        ]);

        $validatedData['kode_barang'] = strtoupper(trim($validatedData['kode_barang']));
        $validatedData['kategori'] = BarangCategory::normalize($validatedData['kategori'], $validatedData['nama_barang']);

        DB::transaction(function () use ($validatedData): void {
            $barang = Barang::create($validatedData);

            if ((int) $barang->stok > 0) {
                StockMovement::create([
                    'barang_id' => $barang->id,
                    'type' => 'in',
                    'quantity' => (int) $barang->stok,
                    'before_stock' => 0,
                    'after_stock' => (int) $barang->stok,
                    'reference' => 'Buat Barang',
                    'notes' => 'Saldo awal saat barang dibuat',
                    'occurred_at' => now(),
                    'created_by' => Auth::id(),
                ]);
            }
        });

        return redirect()->route('barang.index')->with('success', 'Barang berhasil ditambahkan!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Barang $barang)
    {
        // Biarkan kosong
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Barang $barang)
    {
        $categories = BarangCategory::options();

        return view('barang.edit', compact('barang', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Barang $barang)
    {
        $validatedData = $request->validate([
            'kode_barang' => ['required', 'string', 'max:50', Rule::unique('barangs', 'kode_barang')->ignore($barang->id)],
            'nama_barang' => 'required|string|max:100',
            'kategori'    => ['required', 'string', Rule::in(BarangCategory::options())],
            'stok'        => 'required|integer|min:0',
            'min_stock'   => 'required|integer|min:0',
            'satuan'      => 'nullable|string|max:20',
            'expiry_date' => 'nullable|date',
        ]);

        $validatedData['kode_barang'] = strtoupper(trim($validatedData['kode_barang']));
        $validatedData['kategori'] = BarangCategory::normalize($validatedData['kategori'], $validatedData['nama_barang']);

        DB::transaction(function () use ($barang, $validatedData): void {
            $lockedBarang = Barang::query()->lockForUpdate()->findOrFail($barang->id);
            $before = (int) $lockedBarang->stok;

            $lockedBarang->update($validatedData);
            $after = (int) $lockedBarang->stok;

            if ($after !== $before) {
                StockMovement::create([
                    'barang_id' => $lockedBarang->id,
                    'type' => 'adjustment',
                    'quantity' => abs($after - $before),
                    'before_stock' => $before,
                    'after_stock' => $after,
                    'reference' => 'Edit Barang',
                    'notes' => 'Penyesuaian stok via edit barang',
                    'occurred_at' => now(),
                    'created_by' => Auth::id(),
                ]);
            }
        });

        return redirect()->route('barang.index')->with('success', 'Data barang berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Barang $barang)
    {
        $barang->delete();

        return redirect()->route('barang.index')->with('success', 'Barang berhasil diarsipkan tanpa menghapus histori stok.');
    }
}
