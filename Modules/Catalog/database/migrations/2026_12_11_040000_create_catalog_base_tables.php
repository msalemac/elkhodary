<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * أساس الكتالوج: الأقسام (شجرة) · الحالات · الماركات · باني الخصائص · أماكن التخزين.
 * docs/04 §4.2 — الأصناف والنسخ والوحدات في STEP 09.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->string('key', 50)->nullable()->unique();     // 🔒 للأقسام اللي النظام بيعتمد عليها (tires / rims / accessories)
            $table->string('name', 100);
            $table->string('slug', 150)->unique();
            $table->string('icon', 60)->nullable();              // Phosphor (IconPicker)
            $table->string('image')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('tree_path', 255)->nullable()->index(); // للترتيب كشجرة (بيتحسب لوحده)
            $table->unsignedTinyInteger('depth')->default(0);
            $table->timestamps();
        });

        Schema::create('conditions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();                 // new / import / stock / iron …
            $table->string('name', 100);
            $table->string('color', 7)->default('#6B7280');
            $table->boolean('is_unique_set')->default(false);    // طقم فريد: كوده وصوره، وبيتباع كامل
            $table->string('code_prefix', 5)->nullable();        // الافتراضي (والقسم ممكن يغيّره)
            $table->boolean('inspection_enabled')->default(false);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // الحالات المتاحة في كل قسم + بادئة الكود الخاصة بالقسم (NR جنوط جديدة / NT كاوتش جديد …)
        Schema::create('category_condition', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('condition_id')->constrained()->cascadeOnDelete();
            $table->string('code_prefix', 5)->nullable();
            $table->unique(['category_id', 'condition_id']);
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 150)->unique();
            $table->string('logo')->nullable();
            $table->string('country', 60)->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // باني الخصائص
        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();                 // diameter / pcd / offset …
            $table->string('name', 100);
            $table->string('type', 20);                          // number | text | select | multiselect | boolean
            $table->string('unit', 20)->nullable();              // بوصة · مم · J …
            $table->unsignedTinyInteger('decimals')->default(0);
            $table->boolean('show_in_filter')->default(true);
            $table->boolean('show_in_card')->default(false);
            $table->boolean('show_in_specs')->default(true);
            $table->boolean('show_in_title')->default(false);
            $table->string('filter_style', 20)->default('list'); // list | chips | range
            $table->string('help_text', 300)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('attribute_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $table->string('value', 100);                        // القيمة المخزّنة (5x114.3)
            $table->string('label', 100)->nullable();            // الظاهر (لو مختلف)
            $table->unsignedInteger('sort_order')->default(0);
            $table->unique(['attribute_id', 'value']);
        });

        // خصائص كل قسم: إجبارية؟ بتعمل نسخ؟ (الأقسام الفرعية بتورث خصائص الأب)
        Schema::create('category_attribute', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_variant_axis')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unique(['category_id', 'attribute_id']);
        });

        Schema::create('storage_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 30)->nullable()->unique();
            $table->string('notes', 300)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['storage_locations', 'category_attribute', 'attribute_options', 'attributes',
            'brands', 'category_condition', 'conditions', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
