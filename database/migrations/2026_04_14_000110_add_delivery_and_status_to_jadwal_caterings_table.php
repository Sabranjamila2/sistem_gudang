<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_caterings', function (Blueprint $table) {
            if (! Schema::hasColumn('jadwal_caterings', 'lokasi_pengiriman')) {
                $table->string('lokasi_pengiriman', 255)->nullable()->after('porsi');
            }

            if (! Schema::hasColumn('jadwal_caterings', 'status')) {
                $table->string('status', 20)->default('draft')->after('lokasi_pengiriman');
                $table->index('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_caterings', function (Blueprint $table) {
            if (Schema::hasColumn('jadwal_caterings', 'status')) {
                $table->dropIndex(['status']);
                $table->dropColumn('status');
            }

            if (Schema::hasColumn('jadwal_caterings', 'lokasi_pengiriman')) {
                $table->dropColumn('lokasi_pengiriman');
            }
        });
    }
};
