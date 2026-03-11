<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jadwal_caterings', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('sesi', 100);
            $table->string('menu', 255);
            $table->unsignedInteger('porsi')->default(1);
            $table->text('catatan')->nullable();
            $table->text('kebutuhan_bahan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_caterings');
    }
};
