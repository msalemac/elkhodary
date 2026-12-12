<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** STEP 20: سيو الأقسام — عنوان ووصف لجوجل + نص تحت المنتجات */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('meta_title', 70)->nullable()->after('description');
            $table->string('meta_description', 300)->nullable()->after('meta_title');
            $table->text('seo_text')->nullable()->after('meta_description');
        });
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn(['meta_title', 'meta_description', 'seo_text']));
    }
};
