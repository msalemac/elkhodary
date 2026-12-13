<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 📋 جدول المقترحات (CARS-1): بيانات جيل × سنين لموديلات "تغطية مصر" — بتتراجع وتتعدّل قبل ما تتطبّق على العربيات */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_suggestions', function (Blueprint $table) {
            $table->id();
            $table->string('make', 80);                       // زي FitmentWatch.make
            $table->string('model', 120);                     // كلمة الموديل (زي FitmentWatch.model)
            $table->string('label_ar', 120)->nullable();
            $table->string('gen', 60)->nullable();            // الجيل/الشاسيه: MD, AD, CN7
            $table->unsignedSmallInteger('year_from');
            $table->unsignedSmallInteger('year_to')->nullable();
            $table->string('bolt_pattern', 20)->nullable();
            $table->decimal('center_bore', 5, 1)->nullable();
            $table->string('nut_thread', 20)->nullable();
            $table->smallInteger('offset_min')->nullable();
            $table->smallInteger('offset_max')->nullable();
            $table->json('tire_sizes')->nullable();
            $table->string('source_url', 300)->nullable();
            $table->text('note')->nullable();
            $table->boolean('needs_check')->default(false);   // ⚠️ المصدر مش مصري أو فيه شك
            $table->string('status', 10)->default('new');     // new | edited | applied | skipped
            $table->timestamp('applied_at')->nullable();
            $table->unsignedInteger('applied_cars')->default(0);
            $table->timestamps();
            $table->unique(['make', 'model', 'year_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_suggestions');
    }
};
