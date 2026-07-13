<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            if (! Schema::hasColumn('barangs', 'kode_barang')) {
                $table->string('kode_barang', 50)->nullable()->after('id');
            }

            if (! Schema::hasColumn('barangs', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        DB::table('barangs')
            ->select('id', 'kode_barang')
            ->orderBy('id')
            ->chunkById(100, function ($barangs): void {
                foreach ($barangs as $barang) {
                    if (! empty($barang->kode_barang)) {
                        continue;
                    }

                    DB::table('barangs')
                        ->where('id', $barang->id)
                        ->update([
                            'kode_barang' => sprintf('BRG-%06d', $barang->id),
                        ]);
                }
            });

        Schema::table('barangs', function (Blueprint $table) {
            $table->unique('kode_barang');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['barang_id']);
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreign('barang_id')->references('id')->on('barangs')->restrictOnDelete();
        });

        Schema::table('jadwal_catering_items', function (Blueprint $table) {
            $table->dropForeign(['barang_id']);
        });

        Schema::table('jadwal_catering_items', function (Blueprint $table) {
            $table->foreign('barang_id')->references('id')->on('barangs')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['barang_id']);
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreign('barang_id')->references('id')->on('barangs')->cascadeOnDelete();
        });

        Schema::table('jadwal_catering_items', function (Blueprint $table) {
            $table->dropForeign(['barang_id']);
        });

        Schema::table('jadwal_catering_items', function (Blueprint $table) {
            $table->foreign('barang_id')->references('id')->on('barangs')->cascadeOnDelete();
        });

        Schema::table('barangs', function (Blueprint $table) {
            $table->dropUnique(['kode_barang']);

            if (Schema::hasColumn('barangs', 'deleted_at')) {
                $table->dropSoftDeletes();
            }

            if (Schema::hasColumn('barangs', 'kode_barang')) {
                $table->dropColumn('kode_barang');
            }
        });
    }
};
