<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** STEP 13 — تقرير الفحص (اختياري كله): DOT · المداس لكل فردة · التقييم · الإصلاحات */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->unique()->constrained('items')->cascadeOnDelete();
            $table->boolean('skipped')->default(false);           // "من غير فحص" (الموظف اختار يتخطّى)
            $table->unsignedTinyInteger('dot_week')->nullable();   // 1..53
            $table->unsignedSmallInteger('dot_year')->nullable();
            $table->string('dot_photo')->nullable();               // public disk
            $table->string('overall_grade', 40)->nullable();
            $table->json('repairs')->nullable();                    // ['رقعة من جوه', …]
            $table->json('checks')->nullable();                     // [{label, value}] — الاستدارة، الوش… (حر)
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('item_inspection_wheels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_id')->constrained('item_inspections')->cascadeOnDelete();
            $table->unsignedTinyInteger('position');                // 1..n
            $table->decimal('tread_mm', 4, 1)->nullable();
            $table->unsignedTinyInteger('tread_pct')->nullable();
            $table->boolean('tread_pct_is_manual')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_inspection_wheels');
        Schema::dropIfExists('item_inspections');
    }
};
