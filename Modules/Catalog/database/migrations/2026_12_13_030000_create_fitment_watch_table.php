<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 📊 قائمة "عربيات مصر" اللي بنتابع تغطيتها (STEP 24 — 01 §9.8 #6، 02 §28):
 * كل سطر = ماركة + موديل (بيدوّر جوه اسم الموديل) + سنين. التقرير بيقارنها ببيانات العربيات:
 * ✅ كامل · 🟡 ناقص (مقاس كاوتش / سن صواميل / PCD أو سنتر) · ❌ مش موجود. القائمة نفسها بتتعدّل.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fitment_watch', function (Blueprint $table) {
            $table->id();
            $table->string('make', 80);                 // نفس اسم الماركة في المصدر: Toyota
            $table->string('model', 120);               // بيدوّر جوه اسم الموديل: Corolla
            $table->string('label_ar', 120)->nullable(); // تويوتا كورولا
            $table->unsignedSmallInteger('year_from');
            $table->unsignedSmallInteger('year_to')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['make', 'model']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fitment_watch');
    }
};
