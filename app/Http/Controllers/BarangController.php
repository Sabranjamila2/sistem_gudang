<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Http\Request;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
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

        $categories = Barang::select('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori')
            ->filter(function ($v) { return $v !== null && $v !== ''; })
            ->values();

        return view('barang.index', compact('barangs', 'categories', 'nearDays'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('barang.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'nama_barang' => 'required|string|max:100',
            'kategori'    => 'nullable|string|max:50',
            'stok'        => 'required|integer|min:0',
            'satuan'      => 'nullable|string|max:20',
            'expiry_date' => 'nullable|date',
        ]);

        Barang::create($validatedData);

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
        return view('barang.edit', compact('barang'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Barang $barang)
    {
        $validatedData = $request->validate([
            'nama_barang' => 'required|string|max:100',
            'kategori'    => 'nullable|string|max:50',
            'stok'        => 'required|integer|min:0',
            'satuan'      => 'nullable|string|max:20',
            'expiry_date' => 'nullable|date',
        ]);

        $before = (int) $barang->stok;
        $barang->update($validatedData);
        $after = (int) $barang->stok;

        if ($after !== $before) {
            $qty = abs($after - $before);
            StockMovement::create([
                'barang_id' => $barang->id,
                'type' => 'adjustment',
                'quantity' => $qty,
                'before_stock' => $before,
                'after_stock' => $after,
                'reference' => 'Edit Barang',
                'notes' => 'Penyesuaian stok via edit barang',
                'occurred_at' => now(),
                'created_by' => Auth::id(),
            ]);
        }

        return redirect()->route('barang.index')->with('success', 'Data barang berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Barang $barang)
    {
        $barang->delete();

        return redirect()->route('barang.index')->with('success', 'Data barang berhasil dihapus!');
    }
}
