<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P-2 (01 §18.2): فاتورة الشراء — الرأس والسطور. الترحيل للمخزون في P-3.
 * كل المبالغ بالجنيه (2 عشري) · تكلفة الفردة الصافية 4 عشري (بالوحدة الأساسية).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();                       // PI-0001 (رقمنا)
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->string('supplier_ref', 50)->nullable();               // رقم فاتورة التاجر
            $table->date('invoice_date');
            $table->string('discount_type', 6)->default('pct');           // pct · amount
            $table->decimal('discount_value', 14, 2)->default(0);
            $table->decimal('discount_pct', 9, 6)->default(0);            // المبلغ بيتحوّل لنسبة
            $table->boolean('vat_applied')->default(false);
            $table->decimal('vat_rate', 5, 2)->default(0);                // النسبة وقتها
            $table->boolean('vat_in_cost')->default(false);               // الإعداد وقتها
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('after_discount', 14, 2)->default(0);
            $table->decimal('vat_amount', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);                  // المطلوب دفعه
            $table->string('image')->nullable();                          // صورة الفاتورة (قرص خاص — مش public)
            $table->text('notes')->nullable();
            $table->string('status', 10)->default('draft')->index();      // draft · posted · cancelled
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['supplier_id', 'invoice_date']);
        });

        Schema::create('purchase_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('item_variants')->restrictOnDelete();
            $table->foreignId('item_unit_id')->nullable()->constrained('item_units')->nullOnDelete();
            $table->string('unit_name', 50)->default('قطعة');
            $table->decimal('factor', 12, 3)->default(1);                 // كام وحدة أساسية
            $table->decimal('qty', 12, 3);
            $table->decimal('unit_price', 14, 2);                         // سعر الفردة (بالوحدة المختارة)
            $table->decimal('line_total', 14, 2)->default(0);
            $table->decimal('base_qty', 12, 3)->default(0);               // بالوحدة الأساسية
            $table->decimal('net_unit_cost', 14, 4)->default(0);          // تكلفة الوحدة الأساسية بعد الخصم (± الضريبة)
            $table->unsignedInteger('sort_order')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_invoice_lines');
        Schema::dropIfExists('purchase_invoices');
    }
};
