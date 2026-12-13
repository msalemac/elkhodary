<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** L-1 (01 §30): بيع طقمك القديم — طلب العميل بالصور والمقاس ← تقييم وعرض سعر ← المقبول يتحول لمسودة صنف */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_ins', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();                 // TR-0001
            $table->string('name', 100);
            $table->string('phone', 20)->index();
            $table->string('governorate', 40)->nullable();
            $table->string('kind', 10);                             // tires · rims · set
            $table->string('size', 120)->nullable();                // 205/55R16 · جنط 17 5x114.3
            $table->string('brand', 80)->nullable();
            $table->unsignedTinyInteger('qty')->default(4);
            $table->string('year', 20)->nullable();                 // سنة الصنع / DOT
            $table->text('notes')->nullable();                      // حالته من العميل
            $table->json('photos')->nullable();                     // قرص خاص (local) — مش public
            $table->decimal('asking_price', 12, 2)->nullable();
            $table->string('status', 12)->default('new')->index();  // new · reviewing · offered · accepted · rejected · converted
            $table->decimal('offer_price', 12, 2)->nullable();
            $table->string('offer_note', 300)->nullable();
            $table->timestamp('offered_at')->nullable();
            $table->text('staff_notes')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();   // المسودة اللي اتعملت
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_ins');
    }
};
