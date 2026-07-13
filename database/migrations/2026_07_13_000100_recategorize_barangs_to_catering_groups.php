<?php

use App\Support\BarangCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('barangs')->select(['id', 'nama_barang', 'kategori'])->orderBy('id')->cursor() as $barang) {
            $category = BarangCategory::normalize($barang->kategori, $barang->nama_barang)
                ?? BarangCategory::GROCERIES;

            DB::table('barangs')
                ->where('id', $barang->id)
                ->update([
                    'kategori' => $category,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // The previous free-text categories cannot be reconstructed safely.
    }
};
