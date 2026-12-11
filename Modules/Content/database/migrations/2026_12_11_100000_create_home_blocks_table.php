<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // بلوكات الرئيسية: كل بلوك نوع (واجهة، خدمات، أقسام…) + ترتيب + يظهر/يختفي + إعداداته (JSON)
        Schema::create('home_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40);                       // HomeBlocks::TYPES
            $table->string('eyebrow', 120)->nullable();       // سطر صغير فوق العنوان
            $table->string('title', 200)->nullable();
            $table->string('subtitle', 500)->nullable();
            $table->string('background', 20)->default('default'); // default · white · tint · dark · brand
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_blocks');
    }
};
