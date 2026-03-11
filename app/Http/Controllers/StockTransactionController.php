<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;

class StockTransactionController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:manage-stock');
    }

    public function index(Request $request)
    {
        $query = StockMovement::with('barang')
            ->orderByDesc('occurred_at');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('barang_id')) {
            $query->where('barang_id', $request->barang_id);
        }
        if ($request->filled('category')) {
            $cat = trim($request->category);
            $query->whereHas('barang', function ($q) use ($cat) {
                if ($cat === '__none__') {
                    $q->whereNull('kategori')->orWhere('kategori', '');
                } else {
                    $q->whereRaw('LOWER(kategori) LIKE ?', ['%' . strtolower($cat) . '%']);
                }
            });
        }

        $movements = $query->paginate(15)->appends($request->query());
        $barangsQ = Barang::orderBy('nama_barang');
        if ($request->filled('category')) {
            $cat = trim($request->category);
            if ($cat === '__none__') {
                $barangsQ->where(function ($w) { $w->whereNull('kategori')->orWhere('kategori',''); });
            } else {
                $barangsQ->whereRaw('LOWER(kategori) LIKE ?', ['%' . strtolower($cat) . '%']);
            }
        }
        $barangs = $barangsQ->get(['id','nama_barang']);
        $categories = Barang::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori')
            ->map(fn($v) => is_string($v) ? trim($v) : $v)
            ->filter(fn($v) => $v !== null && $v !== '')
            ->unique()
            ->values();

        return view('transactions.index', compact('movements', 'barangs', 'categories'));
    }

    public function createIn(Request $request)
    {
        $cat = $request->get('category');
        $q = Barang::orderBy('nama_barang');
        if ($cat !== null && $cat !== '') {
            if ($cat === '__none__') {
                $q->where(function ($w) { $w->whereNull('kategori')->orWhere('kategori', ''); });
            } else {
                $q->whereRaw('LOWER(kategori) LIKE ?', ['%' . strtolower(trim($cat)) . '%']);
            }
        }
        $barangs = $q->get(['id','nama_barang','stok','kategori']);
        $categories = Barang::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori')
            ->map(fn($v) => is_string($v) ? trim($v) : $v)
            ->filter(fn($v) => $v !== null && $v !== '')
            ->unique()
            ->values();
        return view('transactions.create_in', compact('barangs','categories'));
    }

    public function createOut(Request $request)
    {
        $cat = $request->get('category');
        $q = Barang::orderBy('nama_barang');
        if ($cat !== null && $cat !== '') {
            if ($cat === '__none__') {
                $q->where(function ($w) { $w->whereNull('kategori')->orWhere('kategori', ''); });
            } else {
                $q->whereRaw('LOWER(kategori) LIKE ?', ['%' . strtolower(trim($cat)) . '%']);
            }
        }
        $barangs = $q->get(['id','nama_barang','stok','kategori']);
        $categories = Barang::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori')
            ->map(fn($v) => is_string($v) ? trim($v) : $v)
            ->filter(fn($v) => $v !== null && $v !== '')
            ->unique()
            ->values();
        return view('transactions.create_out', compact('barangs','categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'barang_id' => ['required', 'exists:barangs,id'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'occurred_at' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        $barang = Barang::findOrFail($request->barang_id);
        $before = (int)$barang->stok;
        $qty = (int)$request->quantity;

        if ($request->type === 'out' && $qty > $before) {
            return back()->withErrors(['quantity' => 'Jumlah keluar melebihi stok tersedia.'])->withInput();
        }

        $after = $request->type === 'in' ? ($before + $qty) : ($before - $qty);

        // Update stok barang
        $barang->update(['stok' => $after]);

        // Catat movement
        StockMovement::create([
            'barang_id' => $barang->id,
            'type' => $request->type,
            'quantity' => $qty,
            'before_stock' => $before,
            'after_stock' => $after,
            'reference' => $request->reference,
            'notes' => $request->notes,
            'occurred_at' => $request->occurred_at ? Carbon::parse($request->occurred_at) : now(),
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('transactions.index')->with('success', 'Transaksi stok berhasil disimpan.');
    }
}
