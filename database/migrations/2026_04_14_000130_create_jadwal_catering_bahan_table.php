<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_catering_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_catering_menu_id')->constrained('jadwal_catering_menus')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barangs')->restrictOnDelete();
            $table->unsignedInteger('qty_estimasi');
            $table->unsignedInteger('qty_realisasi')->nullable();
            $table->string('satuan', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['jadwal_catering_menu_id', 'barang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_catering_bahan');
    }
};
