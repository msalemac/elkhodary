<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * الأصناف (docs/04 §4.2): الصنف · النسخ (كل صنف ليه نسخة افتراضية على الأقل) · الوحدات
 * · قيم الخصائص · التجار (سري) · الأقسام الإضافية.
 * الأسعار والمخزون بالحركات في المرحلة 3 — هنا الكمية الافتتاحية بس.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 🔒 سري: عمره ما بيظهر في الموقع
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 30)->nullable();
            $table->string('address', 300)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();                       // ST-0142 (بيتولّد لوحده)
            $table->foreignId('primary_category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('condition_id')->constrained('conditions')->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 250)->unique();
            $table->string('summary', 500)->nullable();
            $table->longText('description')->nullable();
            $table->string('sale_mode', 10)->default('single');         // single | set_only
            $table->unsignedTinyInteger('set_size')->nullable();         // طقم 4 / 5
            $table->string('status', 15)->default('draft')->index();    // draft · in_review · returned · available · reserved · sold · hidden
            $table->json('review_note')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('has_variants')->default(false);
            $table->string('warranty', 300)->nullable();
            $table->string('video_url', 500)->nullable();
            $table->text('internal_notes')->nullable();                 // داخلي
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_training')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        // الصنف بيظهر في أقسام إضافية (والمخزون واحد)
        Schema::create('category_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->unique(['category_id', 'item_id']);
        });

        Schema::create('item_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 30)->unique();                        // كودنا للنسخة: ST-0142 أو AC-0007-2
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('supplier_code', 60)->nullable();
            $table->foreignId('storage_location_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('stock_qty', 12, 3)->default(0);            // بالوحدة الأساسية (كاش — المرحلة 3 بالحركات)
            $table->decimal('low_stock_threshold', 12, 3)->nullable();
            $table->decimal('sale_price', 14, 2)->nullable();           // كاش لآخر سعر (المرحلة 3)
            $table->boolean('is_default')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_training')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['supplier_id', 'supplier_code']);           // كود التاجر ما يتكررش عند نفس التاجر
            $table->index('supplier_code');
        });

        // قيم محاور النسخ (السُمك 15 …)
        Schema::create('variant_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('item_variants')->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('option_id')->nullable()->constrained('attribute_options')->nullOnDelete();
            $table->string('value_text', 200)->nullable();
            $table->decimal('value_number', 14, 4)->nullable();
            $table->unique(['variant_id', 'attribute_id']);
        });

        // الخصائص المشتركة للصنف (للفلترة: indexes)
        Schema::create('item_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('option_id')->nullable()->constrained('attribute_options')->nullOnDelete();
            $table->string('value_text', 300)->nullable();
            $table->decimal('value_number', 14, 4)->nullable();
            $table->index(['attribute_id', 'value_number']);
            $table->index(['attribute_id', 'option_id']);
            $table->index(['item_id', 'attribute_id']);
        });

        // الوحدات: القطعة (أساسية) · طقم 20 · علبة 100
        Schema::create('item_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->decimal('factor', 12, 3)->default(1);               // كام وحدة أساسية
            $table->boolean('purchasable')->default(true);
            $table->boolean('sellable')->default(true);
            $table->decimal('sale_price', 14, 2)->nullable();
            $table->boolean('is_base')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
        });
    }

    public function down(): void
    {
        foreach (['item_units', 'item_attribute_values', 'variant_attribute_values', 'item_variants', 'category_item', 'items', 'suppliers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
