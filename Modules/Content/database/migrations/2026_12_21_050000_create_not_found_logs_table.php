<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SEO-1: سجل الصفحات اللي مش موجودة (404) — عشان تعمل تحويل للروابط القديمة/الغلط */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('not_found_logs', function (Blueprint $table) {
            $table->id();
            $table->string('path', 300)->unique();
            $table->unsignedInteger('hits')->default(1);
            $table->string('referer', 300)->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->string('status', 12)->default('new');      // new | redirected | ignored
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('not_found_logs');
    }
};
