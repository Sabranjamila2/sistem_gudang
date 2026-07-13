<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_catering_menus', function (Blueprint $table) {
            $table->foreignId('menu_id')->nullable()->change();
            $table->string('nama_menu_manual', 150)->nullable()->after('menu_id');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_catering_menus', function (Blueprint $table) {
            $table->dropColumn('nama_menu_manual');
            $table->foreignId('menu_id')->nullable(false)->change();
        });
    }
};
