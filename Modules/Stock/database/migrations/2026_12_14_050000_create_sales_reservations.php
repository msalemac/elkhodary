<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P-5 (01 §18.4 و§18.6): الحجز · البيع (التكلفة بالتلات طرق) · الصرف من أنهي دفعة · المرتجع (لنفس الدفعة)
 * التكاليف في sale_lines = تكلفة الوحدة الأساسية لحظة البيع.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('item_variants')->cascadeOnDelete();
            $table->decimal('qty', 12, 3);
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 300)->nullable();
            $table->dateTime('expires_at')->index();
            $table->string('status', 10)->default('active')->index();     // active · released · sold · expired
            $table->timestamp('released_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();                        // SA-0001
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('sale_date')->index();
            $table->string('payment_method', 20)->default('cash');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('returned_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('status', 10)->default('done')->index();        // done · returned (مرتجع كامل)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sale_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('item_variants')->restrictOnDelete();
            $table->foreignId('item_unit_id')->nullable()->constrained('item_units')->nullOnDelete();
            $table->string('unit_name', 50)->default('قطعة');
            $table->decimal('factor', 12, 3)->default(1);
            $table->decimal('qty', 12, 3);
            $table->decimal('base_qty', 12, 3);
            $table->decimal('unit_price', 14, 2);                          // بالوحدة المختارة
            $table->decimal('line_total', 14, 2);
            $table->decimal('cost_avg', 14, 4)->nullable();                // تكلفة الوحدة الأساسية لحظة البيع ×3 (01 §18.4)
            $table->decimal('cost_fifo', 14, 4)->nullable();
            $table->decimal('cost_last', 14, 4)->nullable();
            $table->decimal('returned_qty', 12, 3)->default(0);            // بالوحدة الأساسية
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::create('sale_line_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_line_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('stock_batches')->nullOnDelete();
            $table->decimal('qty', 12, 3);
            $table->decimal('unit_cost', 14, 4)->nullable();
            $table->decimal('returned_qty', 12, 3)->default(0);
        });

        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();                        // RT-0001
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->dateTime('return_date');
            $table->string('reason', 200)->nullable();
            $table->decimal('amount', 14, 2)->default(0);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sale_return_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_line_id')->constrained()->cascadeOnDelete();
            $table->decimal('qty', 12, 3);                                 // بالوحدة الأساسية
            $table->decimal('amount', 14, 2);
        });
    }

    public function down(): void
    {
        foreach (['sale_return_lines', 'sale_returns', 'sale_line_batches', 'sale_lines', 'sales', 'reservations'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
