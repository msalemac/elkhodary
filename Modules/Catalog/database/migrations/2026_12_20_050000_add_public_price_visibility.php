<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PV-1: إظهار السعر للعميل على 4 مستويات (عام ← قسم ← ماركة ← صنف) + إظهار كود التاجر اختياري. null = زي اللي فوقه */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'brands', 'items'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->boolean('show_price')->nullable());
        }
        Schema::table('items', fn (Blueprint $table) => $table->boolean('show_supplier_code')->nullable());
    }

    public function down(): void
    {
        Schema::table('items', fn (Blueprint $table) => $table->dropColumn('show_supplier_code'));
        foreach (['categories', 'brands', 'items'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('show_price'));
        }
    }
};
