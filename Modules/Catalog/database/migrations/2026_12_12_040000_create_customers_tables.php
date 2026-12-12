<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 👥 العملاء (STEP 18): العميل (بالموبايل) · الاستفسارات ("اطلب نكلمك") · طلبات "بلّغني لما ييجي".
 * أرقام العملاء بيانات شخصية ← الشاشات بصلاحية، ومفيش أي حاجة منها بتظهر في الموقع.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->string('phone', 20)->unique();                 // متطبّع: 01xxxxxxxxx
            $table->string('governorate', 40)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_contact_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('governorate', 40)->nullable();
            $table->string('subject', 200)->nullable();
            $table->text('message')->nullable();
            $table->string('source', 30)->default('callback');    // callback | contact
            $table->string('status', 20)->default('new')->index(); // new | contacted | closed
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('contacted_at')->nullable();
            $table->text('staff_notes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('notify_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('condition_id')->nullable()->constrained()->nullOnDelete();
            $table->json('filters')->nullable();                   // {"tire_width":"205", …}
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('governorate', 40)->nullable();
            $table->string('status', 20)->default('waiting')->index(); // waiting | matched | notified | closed
            $table->foreignId('matched_item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->timestamp('matched_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->text('staff_notes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notify_requests');
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('customers');
    }
};
