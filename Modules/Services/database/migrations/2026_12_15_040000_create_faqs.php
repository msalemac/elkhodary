<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * S-4 (01 §21): الأسئلة الشائعة — أقسام + أسئلة (مسودة/منشور)
 * السؤال ممكن يتربط بخدمة أو قسم أصناف أو صنف ← بيظهر تحت "أسئلة مرتبطة" في صفحته
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faq_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 150)->unique();
            $table->string('icon', 60)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faq_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('question', 300);
            $table->text('answer');
            $table->boolean('is_published')->default(false);   // مسودة لحد ما تراجعها
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();   // قسم أصناف
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
            $table->index(['is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('faq_categories');
    }
};
