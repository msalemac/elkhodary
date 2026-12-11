<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** مركز الشروحات (docs/04 §4.1): الشرح ⓘ لكل خانة وصفحة — للموظف وللعميل */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_entries', function (Blueprint $table) {
            $table->id();
            $table->string('key', 150)->unique();            // catalog.attribute.type · page.list_categories · attr.offset
            $table->string('area', 10)->default('panel');    // panel | site | both
            $table->string('title', 150);
            $table->string('short', 300)->nullable();        // سطر واحد (لما الماوس يعدّي)
            $table->text('body_staff')->nullable();          // الشرح الكامل للموظف
            $table->text('body_customer')->nullable();       // الشرح للعميل في الموقع
            $table->json('examples_ok')->nullable();         // أمثلة صح ✅
            $table->json('examples_bad')->nullable();        // أمثلة غلط ❌
            $table->string('image')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->json('default_snapshot')->nullable();    // النسخة الأصلية من الكود (للرجوع)
            $table->boolean('in_code')->default(true);
            $table->timestamps();
        });

        Schema::create('help_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('help_entry_id')->constrained()->cascadeOnDelete();
            $table->json('snapshot');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_versions');
        Schema::dropIfExists('help_entries');
    }
};
