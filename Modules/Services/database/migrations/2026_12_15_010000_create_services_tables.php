<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * S-1 (01 §8): الخدمات — 4 أقسام و18 خدمة مبدئيًا (كلها من اللوحة)
 * لكل خدمة: الاسم · الوصف القصير · المدة · الأيقونة · الصورة · مجموعات اختيارات (بأسعار داخلية) · بلوكات (S-2)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 150)->unique();
            $table->string('icon', 60)->nullable();          // Phosphor
            $table->string('summary', 300)->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_category_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('slug', 180)->unique();
            $table->string('summary', 400)->nullable();
            $table->string('duration', 60)->nullable();       // "~30 دقيقة"
            $table->string('icon', 60)->nullable();
            $table->string('image')->nullable();
            $table->json('blocks')->nullable();               // S-2: البلوكات المرتبة
            $table->boolean('show_prices')->default(false);   // الأسعار داخلية — بتظهر للعميل بس لو اتفعّلت
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->string('meta_title', 150)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('service_option_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);                      // "النوع" · "المكان"
            $table->boolean('multiple')->default(false);      // اختيار واحد ولا أكتر
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::create('service_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_option_group_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);                      // "طنابير" · "أمامي"
            $table->decimal('price', 12, 2)->nullable();      // داخلي
            $table->unsignedInteger('sort_order')->default(0);
        });
    }

    public function down(): void
    {
        foreach (['service_options', 'service_option_groups', 'services', 'service_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
