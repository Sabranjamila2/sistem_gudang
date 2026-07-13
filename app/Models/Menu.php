<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_menu',
        'kategori',
        'base_pax',
        'deskripsi',
    ];

    public function jadwalMenus()
    {
        return $this->hasMany(JadwalCateringMenu::class);
    }

    public function menuBahans()
    {
        return $this->hasMany(MenuBahan::class);
    }
}
