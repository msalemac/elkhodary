<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P-3 (01 §18.4 و§18.6): الدفعات (عشان FIFO) + دفتر حركات المخزون + إحصائيات التكلفة لكل نسخة
 * item_variants.stock_qty بقى كاش من الدفتر · reserved_qty = المحجوز (P-5)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('item_variants')->cascadeOnDelete();
            $table->foreignId('purchase_invoice_line_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 12)->default('purchase');           // purchase · opening · adjust
            $table->decimal('qty_in', 12, 3);
            $table->decimal('qty_left', 12, 3);
            $table->decimal('unit_cost', 14, 4)->nullable();              // null = مش معروفة (رصيد افتتاحي)
            $table->dateTime('received_at');
            $table->foreignId('storage_location_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['variant_id', 'received_at']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('item_variants')->cascadeOnDelete();
            $table->string('type', 10)->index();                         // in · out · adjust · reserve · unreserve · return · transfer
            $table->decimal('qty', 12, 3);                                // + داخل / − خارج (بالوحدة الأساسية)
            $table->foreignId('batch_id')->nullable()->constrained('stock_batches')->nullOnDelete();
            $table->decimal('unit_cost', 14, 4)->nullable();
            $table->foreignId('storage_location_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ref_type', 30)->nullable();                   // purchase · sale · return · reservation · count · opening
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('note', 300)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['ref_type', 'ref_id']);
            $table->index(['variant_id', 'created_at']);
        });

        Schema::create('variant_cost_stats', function (Blueprint $table) {
            $table->foreignId('variant_id')->primary()->constrained('item_variants')->cascadeOnDelete();
            $table->decimal('last_cost', 14, 4)->nullable();
            $table->decimal('avg_cost', 14, 4)->nullable();
            $table->decimal('min_cost', 14, 4)->nullable();
            $table->decimal('max_cost', 14, 4)->nullable();
            $table->unsignedInteger('batches')->default(0);
            $table->decimal('qty_purchased', 14, 3)->default(0);
            $table->timestamp('updated_at')->nullable();
        });

        Schema::table('item_variants', function (Blueprint $table) {
            $table->decimal('reserved_qty', 12, 3)->default(0)->after('stock_qty');
        });
    }

    public function down(): void
    {
        Schema::table('item_variants', fn (Blueprint $table) => $table->dropColumn('reserved_qty'));
        Schema::dropIfExists('variant_cost_stats');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_batches');
    }
};
