<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // الصفحات الثابتة (من نحن، الضمان، الخصوصية…) — الرابط: /{slug}
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('slug', 150)->unique();     // عربي أو إنجليزي
            $table->longText('content')->nullable();   // HTML من المحرر
            $table->string('meta_title', 150)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
