<?php

namespace App\Services;

use App\Models\JadwalCatering;
use Illuminate\Support\Collection;

class CateringMaterialRecapService
{
    public function build(JadwalCatering $jadwalCatering): array
    {
        $jadwalCatering->loadMissing([
            'jadwalMenus.menu',
            'jadwalMenus.bahans.barang',
        ]);
        $approvedOnly = $jadwalCatering->isApproved() || $jadwalCatering->isConfirmed() || $jadwalCatering->isDone();

        $rows = $jadwalCatering->jadwalMenus
            ->flatMap(function ($jadwalMenu) {
                return $jadwalMenu->bahans->map(function ($bahan) use ($jadwalMenu) {
                    return [
                        'material_key' => $bahan->materialKey(),
                        'barang_id' => $bahan->barang_id,
                        'nama_barang_manual' => $bahan->nama_barang_manual,
                        'kode_barang' => $bahan->materialCode(),
                        'nama_barang' => $bahan->materialName(),
                        'stok' => $bahan->usesMasterBarang() ? (int) ($bahan->barang?->stok ?? 0) : 0,
                        'satuan' => $bahan->satuan ?: ($bahan->barang?->satuan ?? null),
                        'qty_estimasi' => (int) $bahan->qty_estimasi,
                        'qty_realisasi' => $bahan->qty_realisasi !== null ? (int) $bahan->qty_realisasi : null,
                        'menu_nama' => $jadwalMenu->displayName(),
                        'is_approved' => (bool) $bahan->is_approved,
                        'is_manual' => $bahan->isManualItem(),
                    ];
                });
            })
            ->filter(fn ($row) => ! $approvedOnly || $row['is_approved']);

        $materialRecap = $rows
            ->groupBy('material_key')
            ->map(function (Collection $groupedRows) {
                $first = $groupedRows->first();
                $totalEstimasi = (int) $groupedRows->sum('qty_estimasi');
                $hasPendingRealisasi = $groupedRows->contains(fn ($row) => $row['qty_realisasi'] === null);
                $totalRealisasi = $hasPendingRealisasi
                    ? null
                    : (int) $groupedRows->sum(fn ($row) => (int) $row['qty_realisasi']);
                $selisihRealisasi = $totalRealisasi !== null ? $totalRealisasi - $totalEstimasi : null;
                $stokSaatIni = (int) $first['stok'];
                $isManual = (bool) $first['is_manual'];
                $shortageQty = $isManual
                    ? $totalEstimasi
                    : max($totalEstimasi - $stokSaatIni, 0);
                $adjustmentStockEnough = ! $isManual
                    && ($selisihRealisasi === null || $selisihRealisasi <= 0 || $stokSaatIni >= $selisihRealisasi);
                $adjustmentShortageQty = ! $isManual && $selisihRealisasi !== null && $selisihRealisasi > 0
                    ? max($selisihRealisasi - $stokSaatIni, 0)
                    : 0;

                return [
                    'material_key' => $first['material_key'],
                    'barang_id' => $first['barang_id'],
                    'nama_barang_manual' => $first['nama_barang_manual'],
                    'kode_barang' => $first['kode_barang'],
                    'nama_barang' => $first['nama_barang'],
                    'is_manual' => $isManual,
                    'requires_mapping' => $isManual,
                    'stok' => $stokSaatIni,
                    'satuan' => $first['satuan'],
                    'qty_estimasi_total' => $totalEstimasi,
                    'qty_realisasi_total' => $totalRealisasi,
                    'selisih_realisasi' => $selisihRealisasi,
                    'stok_cukup' => ! $isManual && $stokSaatIni >= $totalEstimasi,
                    'shortage_qty' => $shortageQty,
                    'stok_setelah_konfirmasi' => $isManual ? null : $stokSaatIni - $totalEstimasi,
                    'stok_setelah_selesai' => ! $isManual && $selisihRealisasi !== null ? $stokSaatIni - $selisihRealisasi : null,
                    'adjustment_qty' => $selisihRealisasi !== null ? abs($selisihRealisasi) : null,
                    'adjustment_type' => $selisihRealisasi === null
                        ? 'pending'
                        : ($selisihRealisasi > 0 ? 'out' : ($selisihRealisasi < 0 ? 'return' : 'none')),
                    'adjustment_stock_cukup' => $adjustmentStockEnough,
                    'adjustment_shortage_qty' => $adjustmentShortageQty,
                    'is_approved' => $groupedRows->every(fn ($row) => (bool) $row['is_approved']),
                    'menu_breakdown' => $groupedRows->map(function ($row) {
                        return trim($row['menu_nama'].' ('.$row['qty_estimasi'].($row['satuan'] ? ' '.$row['satuan'] : '').')');
                    })->values(),
                ];
            })
            ->sortBy(fn ($item) => strtolower($item['nama_barang']))
            ->values();

        $hasInsufficientStock = $materialRecap->contains(fn ($item) => ! $item['stok_cukup']);
        $hasAdjustmentShortage = $materialRecap->contains(fn ($item) => ! $item['adjustment_stock_cukup']);
        $pendingActualCount = $jadwalCatering->jadwalMenus
            ->flatMap(fn ($jadwalMenu) => $jadwalMenu->bahans)
            ->filter(fn ($bahan) => ! $approvedOnly || (bool) $bahan->is_approved)
            ->whereNull('qty_realisasi')
            ->count();

        return [$materialRecap, $hasInsufficientStock, $pendingActualCount, $hasAdjustmentShortage];
    }

    public function buildPurchaseRequestItems(JadwalCatering $jadwalCatering, string $mode): Collection
    {
        [$materialRecap] = $this->build($jadwalCatering);

        if ($mode === 'adjustment_shortage') {
            return $materialRecap
                ->filter(fn ($item) => (int) $item['adjustment_shortage_qty'] > 0)
                ->map(function ($item) {
                    return [
                        'material_key' => $item['material_key'],
                        'barang_id' => $item['barang_id'],
                        'nama_barang_manual' => $item['nama_barang_manual'],
                        'kode_barang' => $item['kode_barang'],
                        'nama_barang' => $item['nama_barang'],
                        'satuan' => $item['satuan'],
                        'qty_required' => max((int) ($item['selisih_realisasi'] ?? 0), 0),
                        'qty_available' => (int) $item['stok'],
                        'qty_shortage' => (int) $item['adjustment_shortage_qty'],
                        'qty_requested' => (int) $item['adjustment_shortage_qty'],
                        'reason' => 'Tambahan stok untuk penyesuaian realisasi bahan catering',
                    ];
                })
                ->values();
        }

        return $materialRecap
            ->filter(fn ($item) => (int) $item['shortage_qty'] > 0)
            ->map(function ($item) {
                return [
                    'material_key' => $item['material_key'],
                    'barang_id' => $item['barang_id'],
                    'nama_barang_manual' => $item['nama_barang_manual'],
                    'kode_barang' => $item['kode_barang'],
                    'nama_barang' => $item['nama_barang'],
                    'satuan' => $item['satuan'],
                    'qty_required' => (int) $item['qty_estimasi_total'],
                    'qty_available' => (int) $item['stok'],
                    'qty_shortage' => (int) $item['shortage_qty'],
                    'qty_requested' => (int) $item['shortage_qty'],
                    'reason' => $item['is_manual']
                        ? 'Bahan hasil estimasi belum terhubung ke master barang dan perlu dibeli atau dipetakan.'
                        : 'Stok tidak cukup untuk konfirmasi estimasi bahan catering',
                ];
            })
            ->values();
    }
}
