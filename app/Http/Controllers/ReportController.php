<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ItemsSummaryExport;

class ReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:view-reports');
    }

    public function index(Request $request)
    {
        abort_unless(Gate::allows('view-reports'), 403);
        $today = now()->startOfDay();
        $nearDays = (int)($request->get('near_days', 14));

        $totalItems = Barang::count();
        $lowStockCount = Barang::whereColumn('stok', '<=', 'min_stock')->count();
        $nearExpiryCount = Barang::whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$today->toDateString(), $today->clone()->addDays($nearDays)->toDateString()])
            ->count();
        $movementsToday = StockMovement::whereBetween('occurred_at', [$today, $today->clone()->endOfDay()])->count();

        $lowStocks = Barang::whereColumn('stok', '<=', 'min_stock')
            ->orderBy('stok')
            ->paginate(10, ['*'], 'low_stock_page')
            ->appends($request->except('low_stock_page'));
        $nearExpiries = Barang::whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$today->toDateString(), $today->clone()->addDays($nearDays)->toDateString()])
            ->orderBy('expiry_date')
            ->paginate(10, ['*'], 'near_expiry_page')
            ->appends($request->except('near_expiry_page'));
        $barangs = Barang::withTrashed()
            ->orderBy('kode_barang')
            ->orderBy('nama_barang')
            ->get(['id', 'kode_barang', 'nama_barang', 'deleted_at']);

        return view('reports.index', compact(
            'totalItems', 'lowStockCount', 'nearExpiryCount', 'movementsToday', 'lowStocks', 'nearExpiries', 'nearDays', 'barangs'
        ));
    }

    public function stockCard(Request $request)
    {
        abort_unless(Gate::allows('view-reports'), 403);
        $request->validate([
            'barang_id' => ['required', 'exists:barangs,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $barang = Barang::withTrashed()->findOrFail($request->barang_id);
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();

        $movementQuery = StockMovement::where('barang_id', $barang->id)
            ->whereBetween('occurred_at', [$from, $to]);

        $summary = [
            'total' => (clone $movementQuery)->count(),
            'in' => (clone $movementQuery)->where('type', 'in')->count(),
            'out' => (clone $movementQuery)->where('type', 'out')->count(),
            'adjustment' => (clone $movementQuery)->where('type', 'adjustment')->count(),
        ];

        $movements = (clone $movementQuery)
            ->orderBy('occurred_at')
            ->paginate(20)
            ->appends($request->query());

        return view('reports.stock_card', compact('barang', 'movements', 'from', 'to', 'summary'));
    }

    public function movements(Request $request)
    {
        abort_unless(Gate::allows('view-reports'), 403);
        $validated = $request->validate([
            'type' => ['nullable', 'in:in,out,both'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $applyDateFilters = function ($query) use ($validated) {
            if (!empty($validated['from'])) {
                $from = Carbon::parse($validated['from'])->startOfDay();
                $query->where('occurred_at', '>=', $from);
            }
            if (!empty($validated['to'])) {
                $to = Carbon::parse($validated['to'])->endOfDay();
                $query->where('occurred_at', '<=', $to);
            }

            return $query;
        };

        $summaryQuery = $applyDateFilters(StockMovement::query());

        $summary = [
            'total' => (clone $summaryQuery)->count(),
            'in' => (clone $summaryQuery)->where('type', 'in')->count(),
            'out' => (clone $summaryQuery)->where('type', 'out')->count(),
            'adjustment' => (clone $summaryQuery)->where('type', 'adjustment')->count(),
        ];

        $query = $applyDateFilters(StockMovement::with(['barang', 'creator']))
            ->orderByDesc('occurred_at');

        if (!empty($validated['type']) && $validated['type'] !== 'both') {
            $query->where('type', $validated['type']);
        }

        $movements = $query->paginate(15)->appends($request->query());

        return view('reports.movements', compact('movements', 'summary'));
    }
    // Catatan: method export membutuhkan paket DomPDF & Laravel Excel terpasang.
    public function exportPdf(Request $request)
    {
        abort_unless(Gate::allows('view-reports'), 403);
        if (!class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return back()->with('error', 'Paket DomPDF belum terpasang. Jalankan: composer require barryvdh/laravel-dompdf:^3.0');
        }
        $report = $request->get('report');

        if (in_array($report, ['mov_in','mov_out','mov_both'])) {
            $type = $report === 'mov_in' ? 'in' : ($report === 'mov_out' ? 'out' : 'both');
            $query = StockMovement::with(['barang','creator'])->orderByDesc('occurred_at');
            if ($type !== 'both') { $query->where('type', $type); }
            if ($request->filled('from')) { $query->where('occurred_at', '>=', Carbon::parse($request->get('from'))->startOfDay()); }
            if ($request->filled('to')) { $query->where('occurred_at', '<=', Carbon::parse($request->get('to'))->endOfDay()); }
            $movements = $query->get();
            $pdf = Pdf::loadView('reports.pdf_movements', compact('movements','type'));
            $fname = 'laporan-pergerakan-'.($type==='both'?'masuk-keluar':$type).'.pdf';
            return $pdf->download($fname);
        }

        if ($report === 'low') {
            $lowStocks = Barang::whereColumn('stok', '<=', 'min_stock')->orderBy('stok')->get();
            $pdf = Pdf::loadView('reports.pdf_low_stock', compact('lowStocks'));
            return $pdf->download('laporan-stok-rendah.pdf');
        }

        if ($report === 'near_expiry') {
            $today = now()->startOfDay();
            $nearDays = (int) $request->get('near_days', 14);
            $nearExpiries = Barang::whereNotNull('expiry_date')
                ->whereBetween('expiry_date', [$today->toDateString(), $today->clone()->addDays($nearDays)->toDateString()])
                ->orderBy('expiry_date')
                ->get();
            $pdf = Pdf::loadView('reports.pdf_near_expiry', compact('nearExpiries','nearDays'));
            return $pdf->download('laporan-mendekati-kedaluwarsa.pdf');
        }

        // Fallback: summary seperti sebelumnya
        $today = now()->startOfDay();
        $nearDays = 14;
        $totalItems = Barang::count();
        $lowStocks = Barang::whereColumn('stok', '<=', 'min_stock')->orderBy('stok')->get();
        $nearExpiries = Barang::whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$today->toDateString(), $today->clone()->addDays($nearDays)->toDateString()])
            ->orderBy('expiry_date')
            ->get();
        $pdf = Pdf::loadView('reports.pdf_summary', compact('totalItems', 'lowStocks', 'nearExpiries', 'nearDays'));
        return $pdf->download('laporan-stok.pdf');
    }

    public function exportExcel(Request $request)
    {
        abort_unless(Gate::allows('view-reports'), 403);
        if (!class_exists(\Maatwebsite\Excel\Facades\Excel::class)) {
            return back()->with('error', 'Paket Laravel Excel belum terpasang. Jalankan: composer require maatwebsite/excel:^3.1');
        }
        $report = $request->get('report');

        if (in_array($report, ['mov_in','mov_out','mov_both'])) {
            $type = $report === 'mov_in' ? 'in' : ($report === 'mov_out' ? 'out' : 'both');
            $from = $request->get('from');
            $to = $request->get('to');
            return Excel::download(new \App\Exports\MovementsExport($type, $from, $to), 'laporan-pergerakan.xlsx');
        }

        if ($report === 'low') {
            return Excel::download(new \App\Exports\LowStockExport, 'laporan-stok-rendah.xlsx');
        }

        if ($report === 'near_expiry') {
            $nearDays = (int) $request->get('near_days', 14);
            return Excel::download(new \App\Exports\NearExpiryExport($nearDays), 'laporan-mendekati-kedaluwarsa.xlsx');
        }

        // Fallback: summary items
        return Excel::download(new ItemsSummaryExport, 'laporan-stok.xlsx');
    }
}
