<?php

namespace App\Exports;

use App\Models\Barang;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class LowStockExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function collection()
    {
        return Barang::whereColumn('stok', '<=', 'min_stock')
            ->orderBy('stok')
            ->get(['nama_barang','kategori','stok','min_stock','satuan'])
            ->map(function ($b) {
                return [
                    'Nama Barang' => $b->nama_barang,
                    'Kategori' => $b->kategori,
                    'Stok' => $b->stok,
                    'Min Stok' => $b->min_stock,
                    'Satuan' => $b->satuan,
                ];
            });
    }

    public function headings(): array
    {
        return ['Nama Barang','Kategori','Stok','Min Stok','Satuan'];
    }
}
