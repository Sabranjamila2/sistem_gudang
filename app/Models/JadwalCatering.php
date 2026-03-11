<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalCatering extends Model
{
    use HasFactory;

    protected $fillable = [
        'tanggal',
        'sesi',
        'menu',
        'porsi',
        'catatan',
        'kebutuhan_bahan',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function items()
    {
        return $this->hasMany(JadwalCateringItem::class);
    }
}
