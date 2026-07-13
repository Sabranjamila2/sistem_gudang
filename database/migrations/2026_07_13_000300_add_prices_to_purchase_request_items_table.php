<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_request_items', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_request_items', 'estimated_unit_price')) {
                $table->decimal('estimated_unit_price', 15, 2)->nullable()->after('qty_received');
            }

            if (! Schema::hasColumn('purchase_request_items', 'actual_unit_price')) {
                $table->decimal('actual_unit_price', 15, 2)->nullable()->after('estimated_unit_price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_request_items', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_request_items', 'actual_unit_price')) {
                $table->dropColumn('actual_unit_price');
            }

            if (Schema::hasColumn('purchase_request_items', 'estimated_unit_price')) {
                $table->dropColumn('estimated_unit_price');
            }
        });
    }
};
