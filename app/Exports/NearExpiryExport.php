<?php

namespace App\Exports;

use App\Models\Barang;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class NearExpiryExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(private int $nearDays = 14)
    {
    }

    public function collection()
    {
        $today = now()->startOfDay();
        $end = $today->clone()->addDays($this->nearDays)->toDateString();
        return Barang::whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$today->toDateString(), $end])
            ->orderBy('expiry_date')
            ->get(['nama_barang','kategori','stok','expiry_date','satuan'])
            ->map(function ($b) {
                return [
                    'Nama Barang' => $b->nama_barang,
                    'Kategori' => $b->kategori,
                    'Stok' => $b->stok,
                    'Kadaluarsa' => optional($b->expiry_date)->format('Y-m-d'),
                    'Satuan' => $b->satuan,
                ];
            });
    }

    public function headings(): array
    {
        return ['Nama Barang','Kategori','Stok','Kadaluarsa','Satuan'];
    }
}

