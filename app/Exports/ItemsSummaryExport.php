<?php

namespace App\Exports;

use App\Models\Barang;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ItemsSummaryExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function collection()
    {
        return Barang::select(['nama_barang', 'kategori', 'stok', 'min_stock', 'expiry_date', 'satuan', 'updated_at'])->get();
    }

    public function headings(): array
    {
        return [
            'Nama Barang',
            'Kategori',
            'Stok',
            'Min Stok',
            'Kadaluarsa',
            'Satuan',
            'Diubah Pada',
        ];
    }
}

