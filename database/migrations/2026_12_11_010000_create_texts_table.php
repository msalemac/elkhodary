<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // نصوص الموقع واللوحة اللي بتتعدّل من اللوحة (t('key', 'الافتراضي'))
        Schema::create('texts', function (Blueprint $table) {
            $table->id();
            $table->string('key', 150)->unique();       // header.search_placeholder
            $table->string('group', 50)->index();       // header (أول جزء من المفتاح)
            $table->text('default')->nullable();        // من الكود (texts:sync)
            $table->text('value')->nullable();          // التعديل من اللوحة — فاضي = الافتراضي
            $table->boolean('in_code')->default(true);  // لسه مستخدم في الكود؟
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('texts');
    }
};
