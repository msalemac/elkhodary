<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 🚗 سجل العربية والزيارات (V-1 — 01 §19) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('car_make_id')->constrained('car_makes')->restrictOnDelete();
            $table->string('model', 120);
            $table->unsignedSmallInteger('year');
            $table->string('trim', 120)->nullable();
            $table->foreignId('car_id')->nullable()->constrained('cars')->nullOnDelete();   // الربط ببيانات "اختار لعربيتك"
            $table->string('plate_letters', 12)->nullable();
            $table->string('plate_numbers', 8)->nullable();
            $table->string('plate_norm', 24)->nullable()->index();                          // للبحث: حروف من غير مسافات + أرقام إنجليزي
            $table->string('color', 40)->nullable();
            $table->string('tire_size', 40)->nullable();                                    // المقاس اللي على العربية فعلًا
            $table->unsignedTinyInteger('rim_diameter')->nullable();
            $table->unsignedInteger('odometer_last')->nullable();
            $table->date('next_due_date')->nullable()->index();
            $table->unsignedInteger('next_due_km')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();                              // VS-0001
            $table->foreignId('customer_car_id')->constrained('customer_cars')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->dateTime('visited_at')->index();
            $table->unsignedInteger('odometer')->nullable();
            $table->string('technician', 100)->nullable();
            $table->json('readings')->nullable();                                           // {before:{f_camber_l:..}, after:{..}}
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->json('files')->nullable();                                              // قرص local خاص
            $table->date('next_due_date')->nullable();
            $table->unsignedInteger('next_due_km')->nullable();
            $table->char('token', 40)->unique();                                            // /r/{token}
            $table->timestamp('report_sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('visit_service', function (Blueprint $table) {
            $table->foreignId('visit_id')->constrained('visits')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->primary(['visit_id', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_service');
        Schema::dropIfExists('visits');
        Schema::dropIfExists('customer_cars');
    }
};
