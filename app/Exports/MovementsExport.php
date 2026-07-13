<?php

namespace App\Exports;

use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class MovementsExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(private string $type = 'both', private ?string $from = null, private ?string $to = null)
    {
    }

    public function collection()
    {
        $q = StockMovement::with(['barang','creator'])->orderBy('occurred_at');
        if ($this->type !== 'both') {
            $q->where('type', $this->type);
        }
        if (!empty($this->from)) {
            $q->where('occurred_at', '>=', Carbon::parse($this->from)->startOfDay());
        }
        if (!empty($this->to)) {
            $q->where('occurred_at', '<=', Carbon::parse($this->to)->endOfDay());
        }
        return $q->get()->map(function ($m) {
            return [
                'Waktu' => optional($m->occurred_at)->format('Y-m-d H:i'),
                'Barang' => $m->barang->nama_barang ?? '-',
                'Jenis' => $m->type,
                'Qty' => $m->quantity,
                'Before' => $m->before_stock,
                'After' => $m->after_stock,
                'Expired Batch' => $m->incomingExpiryDate()?->format('Y-m-d') ?? '-',
                'Referensi' => $m->reference,
                'Catatan' => $m->displayNotes() ?? '-',
                'Oleh' => $m->creator->name ?? '-',
            ];
        });
    }

    public function headings(): array
    {
        return ['Waktu', 'Barang', 'Jenis', 'Qty', 'Before', 'After', 'Expired Batch', 'Referensi', 'Catatan', 'Oleh'];
    }
}
