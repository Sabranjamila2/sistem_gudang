<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barang extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Tambahkan ini untuk mengizinkan Mass Assignment
     */
    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'kategori',
        'stok',
        'satuan',
        'min_stock',
        'expiry_date',
    ];

    /**
     * Casting atribut model.
     */
    protected $casts = [
        'expiry_date' => 'date',
    ];

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function purchaseRequestItems()
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }
}
