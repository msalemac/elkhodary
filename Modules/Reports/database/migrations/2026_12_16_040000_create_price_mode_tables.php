<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * R-4 (01 §16 · 04 §5.5): وضع الأسعار في المعرض
 * الرموز (Hash) · الجلسات (توكن مخزّن SHA-256) · أجهزة المعرض · المحاولات · السجل (مين شاف أنهي صنف)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_mode_pins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('pin_hash');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->foreignId('set_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('price_mode_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->char('token_hash', 64)->unique();
            $table->string('user_agent', 200)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('price_mode_sessions', function (Blueprint $table) {
            $table->id();
            $table->char('token_hash', 64)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('price_mode_devices')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 200)->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('ended_at')->nullable();
            $table->string('end_reason', 12)->nullable();     // exit · timeout · revoked
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
        });

        Schema::create('price_mode_attempts', function (Blueprint $table) {
            $table->id();
            $table->boolean('success')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('price_mode_devices')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->string('note', 40)->nullable();           // wrong · locked · device · disabled
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('price_mode_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('price_mode_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
            $table->unique(['session_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_mode_views');
        Schema::dropIfExists('price_mode_attempts');
        Schema::dropIfExists('price_mode_sessions');
        Schema::dropIfExists('price_mode_devices');
        Schema::dropIfExists('price_mode_pins');
    }
};
