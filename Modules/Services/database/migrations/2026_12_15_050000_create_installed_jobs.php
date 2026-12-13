<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * S-5 (01 §21): "شغل ركّبناه" — صور (وفيديو يوتيوب) لشغل حقيقي على عربيات العملاء
 * مربوط اختياري بصنف (← "شوفه على عربية" في صفحة الصنف) وبخدمة (← في صفحة الخدمة)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('car_label', 120)->nullable();      // هيونداي توسان 2020
            $table->string('summary', 400)->nullable();
            $table->json('images')->nullable();                 // أول صورة = الغلاف
            $table->string('youtube_url', 300)->nullable();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->date('done_at')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_featured')->default(false);     // بيظهر في بوكس الرئيسية
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_visible', 'done_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installed_jobs');
    }
};
