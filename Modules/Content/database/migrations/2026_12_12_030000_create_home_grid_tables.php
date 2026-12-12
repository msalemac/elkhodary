<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * STEP 15 — باني شبكة الرئيسية (الملف 04 §4.1 و§5.7):
 * نسخ (layouts) ← صفوف (rows بتقسيمة) ← بوكسات (boxes بنوع وإعدادات وأجهزة وجدولة وترتيب موبايل).
 * وبيشيل جدول home_blocks بتاع STEP 12b (المؤقت).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_layouts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_template')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('home_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layout_id')->constrained('home_layouts')->cascadeOnDelete();
            $table->string('preset', 20)->default('full');        // full · half_half · two_one · one_two · thirds
            $table->string('background', 20)->default('default'); // default · soft · dark · red
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('home_boxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('row_id')->constrained('home_rows')->cascadeOnDelete();
            $table->unsignedTinyInteger('slot')->default(0);
            $table->string('type', 40);
            $table->json('settings')->nullable();
            $table->string('devices', 10)->default('both');       // both · desktop · mobile
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('mobile_sort')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::dropIfExists('home_blocks');
    }

    public function down(): void
    {
        Schema::dropIfExists('home_boxes');
        Schema::dropIfExists('home_rows');
        Schema::dropIfExists('home_layouts');
    }
};
