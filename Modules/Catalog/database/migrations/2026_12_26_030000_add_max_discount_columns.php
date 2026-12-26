<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** F-84: أقصى خصم مسموح (٪) — للصنف وللقسم (فاضي = زي اللي فوقه، والعام من إعدادات المتجر) */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['items', 'categories'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->decimal('max_discount', 5, 2)->nullable());
        }
    }

    public function down(): void
    {
        foreach (['items', 'categories'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('max_discount'));
        }
    }
};
