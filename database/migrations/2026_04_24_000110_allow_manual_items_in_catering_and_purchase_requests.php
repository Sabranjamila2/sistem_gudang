<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_catering_bahan', function (Blueprint $table) {
            $table->foreignId('barang_id')->nullable()->change();
            $table->string('nama_barang_manual', 150)->nullable()->after('barang_id');
        });

        Schema::table('purchase_request_items', function (Blueprint $table) {
            $table->foreignId('barang_id')->nullable()->change();
            $table->string('nama_barang_manual', 150)->nullable()->after('barang_id');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_request_items', function (Blueprint $table) {
            $table->dropColumn('nama_barang_manual');
            $table->foreignId('barang_id')->nullable(false)->change();
        });

        Schema::table('jadwal_catering_bahan', function (Blueprint $table) {
            $table->dropColumn('nama_barang_manual');
            $table->foreignId('barang_id')->nullable(false)->change();
        });
    }
};
