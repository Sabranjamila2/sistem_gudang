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
        Schema::table('jadwal_caterings', function (Blueprint $table) {
            $table->dropColumn(['menu', 'kebutuhan_bahan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jadwal_caterings', function (Blueprint $table) {
            $table->string('menu', 255)->default('Belum ada menu')->after('sesi');
            $table->text('kebutuhan_bahan')->nullable()->after('catatan');
        });
    }
};
