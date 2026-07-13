<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('purchase_request_items', 'qty_received')) {
            Schema::table('purchase_request_items', function (Blueprint $table) {
                $table->unsignedInteger('qty_received')->nullable()->after('qty_requested');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('purchase_request_items', 'qty_received')) {
            Schema::table('purchase_request_items', function (Blueprint $table) {
                $table->dropColumn('qty_received');
            });
        }
    }
};
