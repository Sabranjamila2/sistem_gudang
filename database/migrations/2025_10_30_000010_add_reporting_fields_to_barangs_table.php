<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            if (!Schema::hasColumn('barangs', 'min_stock')) {
                $table->integer('min_stock')->default(0)->after('stok');
            }
            if (!Schema::hasColumn('barangs', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('min_stock');
            }
        });
    }

    public function down(): void
    {
        Schema::table('barangs', function (Blueprint $table) {
            if (Schema::hasColumn('barangs', 'expiry_date')) {
                $table->dropColumn('expiry_date');
            }
            if (Schema::hasColumn('barangs', 'min_stock')) {
                $table->dropColumn('min_stock');
            }
        });
    }
};

