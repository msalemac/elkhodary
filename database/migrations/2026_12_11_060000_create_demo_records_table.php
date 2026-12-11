<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** كل سجل تجريبي بيتسجّل هنا ← demo:clear بيمسحهم بالظبط من غير ما يلمس أي بيانات حقيقية */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_records', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10);                      // model | setting
            $table->string('record_type')->nullable();       // كلاس الموديل
            $table->unsignedBigInteger('record_id')->nullable();
            $table->string('setting_class')->nullable();
            $table->string('setting_name', 100)->nullable();
            $table->json('original')->nullable();            // قيمة الإعداد قبل التجريبي
            $table->timestamp('created_at')->nullable();
            $table->index(['record_type', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_records');
    }
};
