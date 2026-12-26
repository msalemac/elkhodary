<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** F-81: نوع التثبيت (صامولة / مسمار) + طول المسمار — يدوي (مش في ANKUSI) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->string('lug_type', 10)->nullable()->after('nut_seat');          // nut | bolt
            $table->decimal('bolt_length', 5, 1)->nullable()->after('lug_type');    // مم — للمسمار بس
        });
    }

    public function down(): void
    {
        Schema::table('cars', fn (Blueprint $table) => $table->dropColumn(['lug_type', 'bolt_length']));
    }
};
