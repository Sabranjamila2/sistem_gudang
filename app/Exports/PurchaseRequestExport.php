<?php

namespace App\Exports;

use App\Models\PurchaseRequest;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PurchaseRequestExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(private readonly PurchaseRequest $purchaseRequest)
    {
    }

    public function collection(): Collection
    {
        $rows = collect();

        $this->purchaseRequest->items
            ->sortBy(fn ($item) => [$item->barang?->kategori ?: 'Manual / Tanpa Kategori', $item->itemName()])
            ->groupBy(fn ($item) => $item->barang?->kategori ?: 'Manual / Tanpa Kategori')
            ->each(function (Collection $items, string $category) use ($rows): void {
                $rows->push([
                    'Kategori' => $category,
                    'Kode Barang' => '',
                    'Nama Barang' => '',
                    'Qty Diminta' => '',
                    'Qty Diterima' => '',
                    'Satuan' => '',
                    'Harga Estimasi' => '',
                    'Total Estimasi' => '',
                    'Harga Sebenarnya' => '',
                    'Total Sebenarnya' => '',
                    'Alasan' => '',
                ]);

                foreach ($items as $item) {
                    $estimatedTotal = $item->estimated_unit_price !== null
                        ? (float) $item->estimated_unit_price * (int) $item->qty_requested
                        : null;
                    $actualTotal = $item->actual_unit_price !== null
                        ? (float) $item->actual_unit_price * (int) ($item->qty_received ?? $item->qty_requested)
                        : null;

                    $rows->push([
                        'Kategori' => '',
                        'Kode Barang' => $item->itemCode(),
                        'Nama Barang' => $item->itemName(),
                        'Qty Diminta' => (int) $item->qty_requested,
                        'Qty Diterima' => $item->qty_received !== null ? (int) $item->qty_received : '',
                        'Satuan' => $item->satuan ?: '',
                        'Harga Estimasi' => $item->estimated_unit_price !== null ? (float) $item->estimated_unit_price : '',
                        'Total Estimasi' => $estimatedTotal !== null ? $estimatedTotal : '',
                        'Harga Sebenarnya' => $item->actual_unit_price !== null ? (float) $item->actual_unit_price : '',
                        'Total Sebenarnya' => $actualTotal !== null ? $actualTotal : '',
                        'Alasan' => $item->reason ?: '',
                    ]);
                }
            });

        return $rows;
    }

    public function headings(): array
    {
        return [
            'Kategori',
            'Kode Barang',
            'Nama Barang',
            'Qty Diminta',
            'Qty Diterima',
            'Satuan',
            'Harga Estimasi',
            'Total Estimasi',
            'Harga Sebenarnya',
            'Total Sebenarnya',
            'Alasan',
        ];
    }
}
