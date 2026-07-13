<?php

use App\Http\Controllers\BarangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalCateringBahanController;
use App\Http\Controllers\JadwalCateringController;
use App\Http\Controllers\JadwalCateringMenuController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseRequestController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockImportController;
use App\Http\Controllers\StockTransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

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

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'no.cache'])
    ->name('dashboard');

Route::middleware(['auth', 'no.cache'])->group(function () {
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
        Route::post('jadwal-catering/{jadwalCatering}/submit', [JadwalCateringController::class, 'submitForApproval'])->whereNumber('jadwalCatering')->name('jadwal-catering.submit');

        Route::get('jadwal-catering/{jadwalCatering}/menus/create', [JadwalCateringMenuController::class, 'create'])->whereNumber('jadwalCatering')->name('jadwal-catering.menus.create');
        Route::post('jadwal-catering/{jadwalCatering}/menus', [JadwalCateringMenuController::class, 'store'])->whereNumber('jadwalCatering')->name('jadwal-catering.menus.store');
        Route::get('jadwal-catering/{jadwalCatering}/menus/{jadwalCateringMenu}/edit', [JadwalCateringMenuController::class, 'edit'])->whereNumber('jadwalCatering')->whereNumber('jadwalCateringMenu')->name('jadwal-catering.menus.edit');
        Route::put('jadwal-catering/{jadwalCatering}/menus/{jadwalCateringMenu}', [JadwalCateringMenuController::class, 'update'])->whereNumber('jadwalCatering')->whereNumber('jadwalCateringMenu')->name('jadwal-catering.menus.update');
        Route::delete('jadwal-catering/{jadwalCatering}/menus/{jadwalCateringMenu}', [JadwalCateringMenuController::class, 'destroy'])->whereNumber('jadwalCatering')->whereNumber('jadwalCateringMenu')->name('jadwal-catering.menus.destroy');
    });
    Route::middleware('can:estimate-catering')->group(function () {
        Route::post('jadwal-catering/{jadwalCatering}/estimate-ai', [JadwalCateringController::class, 'generateAiEstimate'])->whereNumber('jadwalCatering')->name('jadwal-catering.estimate-ai');
        Route::get('jadwal-catering/{jadwalCatering}/menus/{jadwalCateringMenu}/bahan/create', [JadwalCateringBahanController::class, 'create'])->whereNumber('jadwalCatering')->whereNumber('jadwalCateringMenu')->name('jadwal-catering.bahan.create');
        Route::post('jadwal-catering/{jadwalCatering}/menus/{jadwalCateringMenu}/bahan', [JadwalCateringBahanController::class, 'store'])->whereNumber('jadwalCatering')->whereNumber('jadwalCateringMenu')->name('jadwal-catering.bahan.store');
        Route::get('jadwal-catering/{jadwalCatering}/menus/{jadwalCateringMenu}/bahan/{jadwalCateringBahan}/edit', [JadwalCateringBahanController::class, 'edit'])->whereNumber('jadwalCatering')->whereNumber('jadwalCateringMenu')->whereNumber('jadwalCateringBahan')->name('jadwal-catering.bahan.edit');
        Route::put('jadwal-catering/{jadwalCatering}/menus/{jadwalCateringMenu}/bahan/{jadwalCateringBahan}', [JadwalCateringBahanController::class, 'update'])->whereNumber('jadwalCatering')->whereNumber('jadwalCateringMenu')->whereNumber('jadwalCateringBahan')->name('jadwal-catering.bahan.update');
        Route::delete('jadwal-catering/{jadwalCatering}/menus/{jadwalCateringMenu}/bahan/{jadwalCateringBahan}', [JadwalCateringBahanController::class, 'destroy'])->whereNumber('jadwalCatering')->whereNumber('jadwalCateringMenu')->whereNumber('jadwalCateringBahan')->name('jadwal-catering.bahan.destroy');
        Route::post('jadwal-catering/{jadwalCatering}/complete', [JadwalCateringController::class, 'complete'])->whereNumber('jadwalCatering')->name('jadwal-catering.complete');
    });
    Route::middleware('can:confirm-catering')->group(function () {
        Route::post('jadwal-catering/{jadwalCatering}/approve', [JadwalCateringController::class, 'approve'])->whereNumber('jadwalCatering')->name('jadwal-catering.approve');
        Route::post('jadwal-catering/{jadwalCatering}/confirm', [JadwalCateringController::class, 'confirm'])->whereNumber('jadwalCatering')->name('jadwal-catering.confirm');
    });
    Route::post('jadwal-catering/{jadwalCatering}/menus/{jadwalCateringMenu}/bahan/{jadwalCateringBahan}/map-barang', [JadwalCateringBahanController::class, 'mapToMasterBarang'])
        ->whereNumber('jadwalCatering')
        ->whereNumber('jadwalCateringMenu')
        ->whereNumber('jadwalCateringBahan')
        ->name('jadwal-catering.bahan.map');
    Route::middleware('can:manage-purchase-requests')->group(function () {
        Route::get('purchase-requests/create', [PurchaseRequestController::class, 'create'])->name('purchase-requests.create');
        Route::post('purchase-requests', [PurchaseRequestController::class, 'store'])->name('purchase-requests.store');
        Route::post('jadwal-catering/{jadwalCatering}/purchase-requests', [PurchaseRequestController::class, 'storeFromCatering'])
            ->whereNumber('jadwalCatering')
            ->name('purchase-requests.store-from-catering');
        Route::put('purchase-requests/{purchaseRequest}', [PurchaseRequestController::class, 'update'])
            ->whereNumber('purchaseRequest')
            ->name('purchase-requests.update');
    });
    // Jadwal Catering (lihat/detail)
    Route::middleware('can:view-catering')->group(function () {
        Route::get('jadwal-catering', [JadwalCateringController::class, 'index'])->name('jadwal-catering.index');
        Route::get('jadwal-catering/{jadwalCatering}/estimasi', [JadwalCateringController::class, 'estimasi'])->whereNumber('jadwalCatering')->name('jadwal-catering.estimasi');
        Route::get('jadwal-catering/{jadwalCatering}', [JadwalCateringController::class, 'show'])->whereNumber('jadwalCatering')->name('jadwal-catering.show');
    });
    Route::middleware('can:view-purchase-requests')->group(function () {
        Route::get('purchase-requests', [PurchaseRequestController::class, 'index'])->name('purchase-requests.index');
        Route::put('purchase-requests/{purchaseRequest}/costs', [PurchaseRequestController::class, 'updateCosts'])
            ->whereNumber('purchaseRequest')
            ->name('purchase-requests.costs.update');
        Route::get('purchase-requests/{purchaseRequest}/export/pdf', [PurchaseRequestController::class, 'exportPdf'])
            ->whereNumber('purchaseRequest')
            ->name('purchase-requests.export.pdf');
        Route::get('purchase-requests/{purchaseRequest}/export/excel', [PurchaseRequestController::class, 'exportExcel'])
            ->whereNumber('purchaseRequest')
            ->name('purchase-requests.export.excel');
        Route::get('purchase-requests/{purchaseRequest}', [PurchaseRequestController::class, 'show'])
            ->whereNumber('purchaseRequest')
            ->name('purchase-requests.show');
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
        Route::delete('transactions/{stockMovement}', [StockTransactionController::class, 'destroy'])
            ->middleware('can:delete-stock-transactions')
            ->name('transactions.destroy');

        Route::get('transactions/import', [StockImportController::class, 'create'])->name('transactions.import.create');
        Route::post('transactions/import', [StockImportController::class, 'store'])->name('transactions.import.store');
    });
});

require __DIR__.'/auth.php';
