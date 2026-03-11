<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   // ... (use statements) ...

public function up(): void
{
    Schema::create('barangs', function (Blueprint $table) {
        $table->id(); // Ini adalah primary key 'id' (Auto Increment)
        
        // --- TAMBAHKAN KOLOM INI ---
        $table->string('nama_barang', 100);
        $table->string('kategori', 50)->nullable(); // Kategori, boleh kosong
        $table->integer('stok')->default(0);      // Stok, default-nya 0
        $table->string('satuan', 20)->nullable(); // Misal: 'Pcs', 'Box', 'Unit'
        // ----------------------------

        $table->timestamps(); // Ini membuat kolom 'created_at' & 'updated_at'
    });
}

// ... (fungsi down) ...

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('barangs');
    }
};
