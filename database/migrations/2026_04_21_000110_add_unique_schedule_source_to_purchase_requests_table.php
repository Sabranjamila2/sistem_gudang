<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasDuplicates = DB::table('purchase_requests')
            ->select('jadwal_catering_id', 'source_context', DB::raw('COUNT(*) as duplicate_count'))
            ->whereNotNull('jadwal_catering_id')
            ->where('status', '!=', 'cancelled')
            ->groupBy('jadwal_catering_id', 'source_context')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException(
                'Tidak bisa menambahkan unique constraint purchase_requests_active_schedule_source_unique '
                .'karena masih ada data duplicate aktif untuk kombinasi jadwal_catering_id + source_context. '
                .'Bersihkan data duplicate terlebih dahulu.'
            );
        }

        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->string('active_source_context', 30)->nullable()->after('source_context');
        });

        DB::table('purchase_requests')
            ->where('status', '!=', 'cancelled')
            ->update([
                'active_source_context' => DB::raw('source_context'),
            ]);

        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->unique(['jadwal_catering_id', 'active_source_context'], 'purchase_requests_active_schedule_source_unique');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropUnique('purchase_requests_active_schedule_source_unique');
            $table->dropColumn('active_source_context');
        });
    }
};
