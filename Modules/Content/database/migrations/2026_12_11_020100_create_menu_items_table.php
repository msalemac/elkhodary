<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // عناصر القوائم (header / footer) — بالترتيب
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('menu', 30)->index();           // header | footer
            $table->string('label', 100);
            $table->string('type', 20)->default('url');    // home | page | url
            $table->foreignId('page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->string('url', 500)->nullable();
            $table->boolean('new_tab')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
