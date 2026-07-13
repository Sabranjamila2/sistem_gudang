<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_catering_bahan', function (Blueprint $table) {
            $table->boolean('is_approved')->default(true)->after('catatan');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_catering_bahan', function (Blueprint $table) {
            $table->dropColumn('is_approved');
        });
    }
};
