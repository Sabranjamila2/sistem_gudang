<?php

use App\Http\Controllers\Auth\PasswordController;
use Illuminate\Support\Facades\Route;
use App\Models\Barang;
use App\Models\StockMovement;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockTransactionController;
use Illuminate\Support\Carbon;
use App\Http\Controllers\StockImportController;
use App\Http\Controllers\JadwalCateringController;
use App\Models\JadwalCatering;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    $todayStart = now()->startOfDay();
    $todayEnd = now()->endOfDay();
    $nearDays = 14;

    $totalItems = Barang::count();
    $lowStockCount = Barang::whereColumn('stok', '<=', 'min_stock')->count();
    $nearExpiryCount = Barang::whereNotNull('expiry_date')
        ->whereBetween('expiry_date', [$todayStart->toDateString(), $todayStart->clone()->addDays($nearDays)->toDateString()])
        ->count();

    $inToday = StockMovement::where('type', 'in')->whereBetween('occurred_at', [$todayStart, $todayEnd])->count();
    $outToday = StockMovement::where('type', 'out')->whereBetween('occurred_at', [$todayStart, $todayEnd])->count();

    // Chart: 30 hari terakhir IN vs OUT per hari
    $start = now()->subDays(29)->startOfDay();
    $days = collect(range(0, 29))->map(fn($i) => $start->clone()->addDays($i)->format('Y-m-d'));
    $base = array_fill_keys($days->all(), 0);
    $agg = StockMovement::selectRaw('DATE(occurred_at) as d, type, COUNT(*) as c')
        ->whereBetween('occurred_at', [$start, now()])
        ->whereIn('type', ['in', 'out'])
        ->groupBy('d', 'type')
        ->get();
    $inSeries = $base; $outSeries = $base;
    foreach ($agg as $row) {
        $key = Carbon::parse($row->d)->format('Y-m-d');
        if ($row->type === 'in') { $inSeries[$key] = (int)$row->c; }
        if ($row->type === 'out') { $outSeries[$key] = (int)$row->c; }
    }

    // Chart: Komposisi kategori berdasarkan stok (qty). Jika price ada, bisa dikalikan untuk nilai.
    $cats = Barang::selectRaw("COALESCE(NULLIF(kategori,''),'Tanpa Kategori') as kategori, SUM(stok) as total")
        ->groupBy('kategori')->orderByDesc('total')->get();
    $catLabels = $cats->pluck('kategori');
    $catData = $cats->pluck('total');

    // Chart: Top 10 item paling bergerak (frekuensi movement) 30 hari terakhir (Admin & Manajer akan melihatnya)
    $top = StockMovement::join('barangs', 'stock_movements.barang_id', '=', 'barangs.id')
        ->whereBetween('occurred_at', [$start, now()])
        ->selectRaw('barangs.nama_barang as nama, COUNT(*) as c')
        ->groupBy('barangs.nama_barang')
        ->orderByDesc('c')
        ->limit(10)
        ->get();
    $topLabels = $top->pluck('nama');
    $topData = $top->pluck('c');

    // Jadwal catering untuk kalender (awal bulan ini - akhir bulan depan)
    $calendarStart = now()->startOfMonth();
    $calendarEnd = now()->addMonth()->endOfMonth();
    $cateringByDate = JadwalCatering::whereBetween('tanggal', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
        ->orderBy('tanggal')
        ->orderBy('sesi')
        ->get()
        ->groupBy(fn($j) => Carbon::parse($j->tanggal)->format('Y-m-d'));

    return view('dashboard', [
        'totalItems' => $totalItems,
        'lowStockCount' => $lowStockCount,
        'nearExpiryCount' => $nearExpiryCount,
        'inToday' => $inToday,
        'outToday' => $outToday,
        'nearDays' => $nearDays,
        'chartDays' => $days,
        'chartIn' => array_values($inSeries),
        'chartOut' => array_values($outSeries),
        'catLabels' => $catLabels,
        'catData' => $catData,
        'topLabels' => $topLabels,
        'topData' => $topData,
        'cateringByDate' => $cateringByDate,
        'calendarStart' => $calendarStart,
        'calendarEnd' => $calendarEnd,
    ]);
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Rute untuk CRUD Barang (Sudah ada)
    Route::resource('barang', BarangController::class);
    
    // Rute untuk CRUD User (Sudah ada)
    Route::resource('users', UserController::class);

    Route::middleware('can:manage-catering')->group(function () {
        Route::get('jadwal-catering/create', [JadwalCateringController::class, 'create'])->name('jadwal-catering.create');
        Route::post('jadwal-catering', [JadwalCateringController::class, 'store'])->name('jadwal-catering.store');
        Route::get('jadwal-catering/{jadwalCatering}/edit', [JadwalCateringController::class, 'edit'])->whereNumber('jadwalCatering')->name('jadwal-catering.edit');
        Route::put('jadwal-catering/{jadwalCatering}', [JadwalCateringController::class, 'update'])->whereNumber('jadwalCatering')->name('jadwal-catering.update');
        Route::delete('jadwal-catering/{jadwalCatering}', [JadwalCateringController::class, 'destroy'])->whereNumber('jadwalCatering')->name('jadwal-catering.destroy');
    });
    Route::middleware('can:estimate-catering')->group(function () {
        Route::get('jadwal-catering/{jadwalCatering}/estimasi', [JadwalCateringController::class, 'estimasi'])->whereNumber('jadwalCatering')->name('jadwal-catering.estimasi');
        Route::put('jadwal-catering/{jadwalCatering}/estimasi', [JadwalCateringController::class, 'updateEstimasi'])->whereNumber('jadwalCatering')->name('jadwal-catering.estimasi.update');
        Route::get('jadwal-catering/{jadwalCatering}/pemakaian', [JadwalCateringController::class, 'addItem'])->whereNumber('jadwalCatering')->name('jadwal-catering.items.create');
        Route::post('jadwal-catering/{jadwalCatering}/pemakaian', [JadwalCateringController::class, 'storeItem'])->whereNumber('jadwalCatering')->name('jadwal-catering.items.store');
    });
    // Jadwal Catering (lihat/detail)
    Route::middleware('can:view-catering')->group(function () {
        Route::get('jadwal-catering', [JadwalCateringController::class, 'index'])->name('jadwal-catering.index');
        Route::get('jadwal-catering/{jadwalCatering}', [JadwalCateringController::class, 'show'])->whereNumber('jadwalCatering')->name('jadwal-catering.show');
    });

    // Laporan (Admin & Manajer) via gate 'view-reports'
    Route::middleware('can:view-reports')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/stock-card', [ReportController::class, 'stockCard'])->name('reports.stock-card');
        Route::get('reports/movements', [ReportController::class, 'movements'])->name('reports.movements');
        Route::get('reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
    });

    // Transaksi Stok (Admin saja) via gate 'manage-stock'
    Route::middleware('can:manage-stock')->group(function () {
        Route::get('transactions', [StockTransactionController::class, 'index'])->name('transactions.index');
        Route::get('transactions/in/create', [StockTransactionController::class, 'createIn'])->name('transactions.in.create');
        Route::get('transactions/out/create', [StockTransactionController::class, 'createOut'])->name('transactions.out.create');
        Route::post('transactions', [StockTransactionController::class, 'store'])->name('transactions.store');

        Route::get('transactions/import', [StockImportController::class, 'create'])->name('transactions.import.create');
        Route::post('transactions/import', [StockImportController::class, 'store'])->name('transactions.import.store');
    });
});

require __DIR__.'/auth.php';
