<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequestItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_request_id',
        'barang_id',
        'nama_barang_manual',
        'qty_required',
        'qty_available',
        'qty_shortage',
        'qty_requested',
        'qty_received',
        'estimated_unit_price',
        'actual_unit_price',
        'satuan',
        'reason',
        'notes',
    ];

    protected $casts = [
        'estimated_unit_price' => 'decimal:2',
        'actual_unit_price' => 'decimal:2',
    ];

    public function purchaseRequest()
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class)->withTrashed();
    }

    public function isManualItem(): bool
    {
        return $this->barang_id === null && trim((string) $this->nama_barang_manual) !== '';
    }

    public function itemCode(): string
    {
        if ($this->barang_id !== null) {
            return $this->barang?->kode_barang ?? '-';
        }

        return 'MANUAL';
    }

    public function itemName(): string
    {
        if ($this->barang_id !== null) {
            return $this->barang?->nama_barang ?? 'Barang terarsip';
        }

        return trim((string) $this->nama_barang_manual) ?: 'Bahan manual';
    }

    public function itemLabel(): string
    {
        return trim($this->itemCode().' - '.$this->itemName());
    }
}
