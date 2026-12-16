<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** V-2: تذكيرات الضبط + "المقاس ده الأصلي" (بيغذّي اختار لعربيتك) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_cars', function (Blueprint $table) {
            $table->boolean('tire_is_oe')->default(false)->after('rim_diameter');
            $table->timestamp('reminded_at')->nullable()->after('next_due_km');
        });
    }

    public function down(): void
    {
        Schema::table('customer_cars', fn (Blueprint $table) => $table->dropColumn(['tire_is_oe', 'reminded_at']));
    }
};
