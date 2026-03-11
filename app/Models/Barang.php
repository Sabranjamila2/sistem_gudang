<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    use HasFactory;

    /**
     * Tambahkan ini untuk mengizinkan Mass Assignment
     */
    protected $fillable = [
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
}
