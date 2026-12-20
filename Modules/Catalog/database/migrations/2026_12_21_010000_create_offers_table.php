<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** O-1: العروض والخصومات للعميل (%) — على كل الأصناف أو أقسام أو ماركات أو أصناف بعينها، بتاريخ بداية ونهاية */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('type', 10)->default('percent');          // percent | amount
            $table->decimal('value', 12, 2);
            $table->string('applies_to', 12)->default('all');        // all | categories | brands | items
            $table->json('category_ids')->nullable();
            $table->json('brand_ids')->nullable();
            $table->json('item_ids')->nullable();
            $table->string('badge_label', 40)->nullable();           // فاضي ← "خصم 10%"
            $table->string('badge_color', 20)->default('#E31E24');
            $table->string('image')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_on_page')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
