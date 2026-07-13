<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pr', 40)->nullable()->unique();
            $table->foreignId('jadwal_catering_id')->nullable()->constrained('jadwal_caterings')->nullOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('open')->index();
            $table->string('source_context', 30)->default('draft_shortage')->index();
            $table->string('judul', 150);
            $table->date('needed_at')->nullable()->index();
            $table->unsignedInteger('total_items')->default(0);
            $table->unsignedInteger('total_shortage_qty')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained('purchase_requests')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barangs')->restrictOnDelete();
            $table->unsignedInteger('qty_required')->default(0);
            $table->unsignedInteger('qty_available')->default(0);
            $table->unsignedInteger('qty_shortage')->default(0);
            $table->unsignedInteger('qty_requested')->default(0);
            $table->string('satuan', 30)->nullable();
            $table->string('reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['purchase_request_id', 'barang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_request_items');
        Schema::dropIfExists('purchase_requests');
    }
};
