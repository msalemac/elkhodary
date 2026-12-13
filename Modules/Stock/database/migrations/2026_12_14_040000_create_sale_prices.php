<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** P-4 (01 §18.3): سجل أسعار البيع — الظاهر = آخر سعر (item_variants.sale_price كاش) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('item_variants')->cascadeOnDelete();
            $table->decimal('price', 14, 2);
            $table->string('reason', 200)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index(['variant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_prices');
    }
};
