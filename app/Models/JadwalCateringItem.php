<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalCateringItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'jadwal_catering_id',
        'barang_id',
        'quantity',
        'notes',
        'occurred_at',
        'created_by',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
    ];

    public function jadwalCatering()
    {
        return $this->belongsTo(JadwalCatering::class);
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }
}
