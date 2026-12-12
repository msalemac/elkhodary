<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 📈 كل بحث في "اختار لعربيتك" (STEP 25 — 01 §9.9): أكتر عربيات ومقاسات · الأبحاث اللي ملهاش مخزون = فرص شراء */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fitment_searches', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 6);                                  // car | tire | rim
            $table->foreignId('car_id')->nullable()->constrained()->nullOnDelete();
            $table->string('query', 60)->nullable();                     // 205/55R16 · 17|5x114.3
            $table->unsignedTinyInteger('rim')->nullable();
            $table->unsignedSmallInteger('results')->default(0);        // عدد الأطقم المتاحة (مباشر + بديل + بإضافة)
            $table->boolean('is_staff')->default(false);
            $table->string('visitor', 16)->nullable();                   // بصمة مختصرة (من غير IP)
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['mode', 'results']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fitment_searches');
    }
};
