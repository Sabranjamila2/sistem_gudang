<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_bahans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barangs')->restrictOnDelete();
            $table->unsignedInteger('qty');
            $table->string('satuan', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['menu_id', 'barang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_bahans');
    }
};
