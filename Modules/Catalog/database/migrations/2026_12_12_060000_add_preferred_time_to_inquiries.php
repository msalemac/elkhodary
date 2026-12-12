<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** STEP 21b (01 §15): "اطلب مكالمة" = الاسم + الرقم + الميعاد المناسب */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', fn (Blueprint $table) => $table->string('preferred_time', 60)->nullable()->after('message'));
    }

    public function down(): void
    {
        Schema::table('inquiries', fn (Blueprint $table) => $table->dropColumn('preferred_time'));
    }
};
