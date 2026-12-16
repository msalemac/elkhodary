<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 📅 الحجز أونلاين (B-1): طلب حجز + سعة كل يوم (يدوي من اللوحة) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_days', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->unsignedSmallInteger('capacity')->nullable();   // فاضي = الافتراضي من الإعدادات
            $table->boolean('closed')->default(false);
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();     // BK-0001
            $table->string('name', 100);
            $table->string('phone', 20)->index();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->unsignedBigInteger('customer_car_id')->nullable()->index();   // من سجل العربية لو موجود
            $table->foreignId('car_make_id')->nullable()->constrained('car_makes')->nullOnDelete();
            $table->string('model', 120)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->date('preferred_date')->index();
            $table->string('period', 10)->nullable();                // morning | noon | evening
            $table->text('notes')->nullable();
            $table->string('status', 12)->default('new')->index();  // new | confirmed | done | cancelled | no_show
            $table->dateTime('confirmed_for')->nullable();            // الميعاد اللي اتأكد
            $table->text('staff_notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('visit_id')->nullable();
            $table->string('source', 10)->default('site');            // site | phone
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('booking_service', function (Blueprint $table) {
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->primary(['booking_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_service');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('booking_days');
    }
};
