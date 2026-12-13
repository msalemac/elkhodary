<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** H-3: سجل نشر الرئيسية — مين نشر أنهي نسخة وإمتى، وكانت مكان أنهي نسخة (للرجوع بضغطة) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_publish_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('home_layout_id')->nullable()->constrained()->nullOnDelete();
            $table->string('layout_name', 150);
            $table->foreignId('previous_id')->nullable()->constrained('home_layouts')->nullOnDelete();
            $table->string('previous_name', 150)->nullable();
            $table->string('action', 10)->default('publish');   // publish · rollback
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_publish_logs');
    }
};
