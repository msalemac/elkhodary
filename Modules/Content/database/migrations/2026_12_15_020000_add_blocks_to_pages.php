<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** S-2 (01 §21): البلوكات المرتبة للصفحات الثابتة (و"من نحن" في S-3) — بتظهر تحت المحتوى */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', fn (Blueprint $table) => $table->json('blocks')->nullable()->after('content'));
    }

    public function down(): void
    {
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('blocks'));
    }
};
