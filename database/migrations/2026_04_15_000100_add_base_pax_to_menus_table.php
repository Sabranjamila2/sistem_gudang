<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            if (! Schema::hasColumn('menus', 'base_pax')) {
                $table->unsignedInteger('base_pax')->default(1)->after('kategori');
            }
        });

        DB::table('menus')
            ->whereNull('base_pax')
            ->update(['base_pax' => 1]);
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            if (Schema::hasColumn('menus', 'base_pax')) {
                $table->dropColumn('base_pax');
            }
        });
    }
};
