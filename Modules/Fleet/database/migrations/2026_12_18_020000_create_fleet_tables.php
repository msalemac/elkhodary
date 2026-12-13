<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * L-2 (01 §30): الشركات والأساطيل
 * طلبات العرض (من الموقع) · الشركات (التعاقد والخصم) · عربياتها · أسعار التعاقد · الشغل المتعمل (← التقرير الشهري)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fleet_companies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('contact_name', 100)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('governorate', 40)->nullable();
            $table->string('tax_no', 40)->nullable();
            $table->string('status', 10)->default('active')->index();   // active · paused · ended
            $table->decimal('discount_pct', 5, 2)->default(0);          // خصم عام على الشغل
            $table->string('payment_terms', 100)->nullable();           // شهري · 30 يوم …
            $table->date('contract_starts')->nullable();
            $table->date('contract_ends')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('account_manager')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fleet_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fleet_company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('car_id')->nullable()->constrained('cars')->nullOnDelete();
            $table->string('label', 120);                 // تويوتا هايس 2021 — توزيع 1
            $table->string('plate', 30)->nullable();      // داخلي
            $table->string('driver', 100)->nullable();
            $table->string('tire_size', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('fleet_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fleet_company_id')->constrained()->cascadeOnDelete();
            $table->string('label', 150);                 // ضبط زوايا · ترصيص 4 عجل · كاوتش 195/15C
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->decimal('price', 12, 2);
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('fleet_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fleet_company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fleet_vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->date('done_at')->index();
            $table->string('work', 200);
            $table->unsignedInteger('odometer')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('invoice_ref', 40)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fleet_requests', function (Blueprint $table) {
            $table->id();
            $table->string('company', 150);
            $table->string('contact_name', 100);
            $table->string('phone', 20);
            $table->string('email', 150)->nullable();
            $table->string('governorate', 40)->nullable();
            $table->unsignedInteger('fleet_size')->nullable();
            $table->string('vehicle_types', 200)->nullable();
            $table->json('needs')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 12)->default('new')->index();   // new · contacted · won · lost
            $table->foreignId('fleet_company_id')->nullable()->constrained()->nullOnDelete();
            $table->text('staff_notes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['fleet_requests', 'fleet_jobs', 'fleet_prices', 'fleet_vehicles', 'fleet_companies'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
