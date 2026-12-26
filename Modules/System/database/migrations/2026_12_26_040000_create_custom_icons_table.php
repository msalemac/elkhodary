<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** F-85: أيقوناتي — أيقونات مرفوعة (SVG/PNG/WebP) بتظهر في اختيار الأيقونة في كل حتة */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_icons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('key', 60)->unique();      // القيمة المتخزّنة = custom:{key}
            $table->string('path');                    // disk public
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_icons');
    }
};
