<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** S-3 (01 §21): فريق العمل — بيظهر في بلوك "الفريق" (صفحة من نحن أو أي صفحة) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('role', 120)->nullable();           // فني زوايا · مدير المركز …
            $table->string('photo')->nullable();
            $table->string('bio', 400)->nullable();
            $table->unsignedSmallInteger('years')->nullable();  // سنين خبرة
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
    }
};
