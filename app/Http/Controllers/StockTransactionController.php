<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockMovement;
use App\Support\BarangCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockTransactionController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:manage-stock');
    }

    public function index(Request $request)
    {
        $baseQuery = StockMovement::with(['barang', 'creator'])
            ->orderByDesc('occurred_at');

        if ($request->filled('barang_id')) {
            $baseQuery->where('barang_id', $request->barang_id);
        }
        if ($request->filled('category')) {
            $cat = trim($request->category);
            $baseQuery->whereHas('barang', function ($q) use ($cat) {
                if ($cat === '__none__') {
                    $q->whereNull('kategori')->orWhere('kategori', '');
                } else {
                    $q->where('kategori', $cat);
                }
            });
        }

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'in' => (clone $baseQuery)->where('type', 'in')->count(),
            'out' => (clone $baseQuery)->where('type', 'out')->count(),
            'adjustment' => (clone $baseQuery)->where('type', 'adjustment')->count(),
        ];

        $query = clone $baseQuery;

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $movements = $query->paginate(15)->appends($request->query());
        $barangsQ = Barang::orderBy('kode_barang')->orderBy('nama_barang');
        if ($request->filled('category')) {
            $cat = trim($request->category);
            if ($cat === '__none__') {
                $barangsQ->where(function ($w) { $w->whereNull('kategori')->orWhere('kategori',''); });
            } else {
                $barangsQ->where('kategori', $cat);
            }
        }
        $barangs = $barangsQ->get(['id', 'kode_barang', 'nama_barang']);
        $categories = BarangCategory::options();

        return view('transactions.index', compact('movements', 'barangs', 'categories', 'summary'));
    }

    public function createIn(Request $request)
    {
        $cat = $request->get('category');
        $q = Barang::orderBy('kode_barang')->orderBy('nama_barang');
        if ($cat !== null && $cat !== '') {
            if ($cat === '__none__') {
                $q->where(function ($w) { $w->whereNull('kategori')->orWhere('kategori', ''); });
            } else {
                $q->where('kategori', trim($cat));
            }
        }
        $barangs = $q->get(['id', 'kode_barang', 'nama_barang', 'stok', 'kategori']);
        $categories = BarangCategory::options();
        return view('transactions.create_in', compact('barangs','categories'));
    }

    public function createOut(Request $request)
    {
        $cat = $request->get('category');
        $q = Barang::orderBy('kode_barang')->orderBy('nama_barang');
        if ($cat !== null && $cat !== '') {
            if ($cat === '__none__') {
                $q->where(function ($w) { $w->whereNull('kategori')->orWhere('kategori', ''); });
            } else {
                $q->where('kategori', trim($cat));
            }
        }
        $barangs = $q->get(['id', 'kode_barang', 'nama_barang', 'stok', 'kategori']);
        $categories = BarangCategory::options();
        return view('transactions.create_out', compact('barangs','categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'barang_id' => ['required', Rule::exists('barangs', 'id')->whereNull('deleted_at')],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'occurred_at' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        $qty = (int) $request->quantity;

        $result = DB::transaction(function () use ($request, $qty) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($request->barang_id);
            $before = (int) $barang->stok;
            $occurredAt = $request->occurred_at ? Carbon::parse($request->occurred_at) : now();
            $inputExpiryDate = $request->expiry_date ? Carbon::parse($request->expiry_date)->startOfDay() : null;

            if ($request->type === 'out' && $qty > $before) {
                return false;
            }

            $after = $request->type === 'in' ? ($before + $qty) : ($before - $qty);
            $barangUpdate = ['stok' => $after];

            if ($request->type === 'in' && $inputExpiryDate) {
                $currentExpiryDate = $barang->expiry_date ? Carbon::parse($barang->expiry_date)->startOfDay() : null;

                $barangUpdate['expiry_date'] = $before <= 0 || ! $currentExpiryDate || $inputExpiryDate->lt($currentExpiryDate)
                    ? $inputExpiryDate->toDateString()
                    : $currentExpiryDate->toDateString();
            }

            $movementNotes = collect([
                $request->notes,
                $request->type === 'in' && $inputExpiryDate
                    ? 'Expired batch: '.$inputExpiryDate->toDateString()
                    : null,
            ])->filter()->implode(PHP_EOL);

            $barang->update($barangUpdate);

            StockMovement::create([
                'barang_id' => $barang->id,
                'type' => $request->type,
                'quantity' => $qty,
                'before_stock' => $before,
                'after_stock' => $after,
                'reference' => $request->reference,
                'notes' => $movementNotes !== '' ? $movementNotes : null,
                'occurred_at' => $occurredAt,
                'created_by' => Auth::id(),
            ]);

            return true;
        });

        if ($result === false) {
            return back()->withErrors(['quantity' => 'Jumlah keluar melebihi stok tersedia.'])->withInput();
        }

        return redirect()->route('transactions.index')->with('success', 'Transaksi stok berhasil disimpan.');
    }

    public function destroy(StockMovement $stockMovement)
    {
        $result = DB::transaction(function () use ($stockMovement) {
            $movement = StockMovement::query()->lockForUpdate()->findOrFail($stockMovement->id);
            $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($movement->barang_id);

            $stockDelta = (int) $movement->after_stock - (int) $movement->before_stock;
            $restoredStock = (int) $barang->stok - $stockDelta;

            if ($restoredStock < 0) {
                return false;
            }

            $barang->update(['stok' => $restoredStock]);
            $movement->delete();

            return true;
        });

        if ($result === false) {
            return back()->withErrors([
                'delete' => 'Transaksi tidak dapat dihapus karena akan membuat stok barang menjadi negatif.',
            ]);
        }

        return redirect()->route('transactions.index')->with('success', 'Transaksi stok berhasil dihapus.');
    }
}
