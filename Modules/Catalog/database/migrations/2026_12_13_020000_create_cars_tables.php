<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🚗 بيانات العربيات لـ "اختار لعربيتك" (STEP 23 — 01 §9.8، 02 §28):
 *   car_makes: الماركة (الاسم من المصدر + اسم عربي + مشهورة في مصر)
 *   cars: موديل × سنين (× فئة) — PCD والسنتر والجنط الأصلي والأوفست والمقاسات المسموحة والكاوتش الأصلي والصواميل والحساسات
 * المصدر: ANKUSI (CC BY 4.0) / يدوي / زيارة · أي تعديل يدوي بيقفل السطر 🔒 ضد التحديث.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_makes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();          // من المصدر: Toyota
            $table->string('name_ar', 80)->nullable();     // تويوتا
            $table->string('slug', 90)->unique();
            $table->boolean('is_popular')->default(false); // مشهورة في مصر ← فوق في الاختيار
            $table->boolean('is_visible')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_make_id')->constrained()->cascadeOnDelete();
            $table->string('model', 120);
            $table->string('model_ar', 120)->nullable();
            $table->unsignedSmallInteger('year_from');
            $table->unsignedSmallInteger('year_to')->nullable();     // null = لحد دلوقتي
            $table->string('trim', 120)->nullable();                 // الفئة / الشكل (لو الموديل ليه أكتر من نسخة)
            $table->string('chassis_code', 40)->nullable();
            // الجنط
            $table->string('bolt_pattern', 20)->nullable()->index(); // 5x114.3
            $table->unsignedTinyInteger('lug_count')->nullable();
            $table->decimal('center_bore', 5, 1)->nullable();
            $table->decimal('center_bore_rear', 5, 1)->nullable();
            $table->json('oe_wheels')->nullable();                   // [{d:17,w:7.5,et:45}]
            $table->string('flush_wheel', 60)->nullable();
            $table->string('max_wheel', 60)->nullable();
            $table->smallInteger('offset_min')->nullable();
            $table->smallInteger('offset_max')->nullable();
            $table->json('rim_sizes')->nullable();                   // الأقطار المسموحة [16,17,18]
            // الكاوتش والصواميل والحساسات (مش في ANKUSI — يدوي)
            $table->json('tire_sizes')->nullable();                  // ["205/55R16"]
            $table->string('nut_thread', 20)->nullable();            // M12x1.5
            $table->string('nut_seat', 20)->nullable();              // cone | ball | flat
            $table->boolean('has_tpms')->nullable();
            // المصدر
            $table->string('source', 10)->default('manual');         // ankusi | manual | visit
            $table->string('source_url', 300)->nullable();
            $table->string('external_key', 64)->nullable()->unique();
            $table->boolean('is_locked')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['car_make_id', 'model', 'year_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cars');
        Schema::dropIfExists('car_makes');
    }
};
