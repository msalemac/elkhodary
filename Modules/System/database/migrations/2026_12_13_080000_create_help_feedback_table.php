<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CLOSE-4 (01 §22): فتحات الشروحات وتقييمها 👍👎 — للموظف والعميل · من غير IP */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_feedback', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->index();
            $table->string('audience', 10);               // staff · customer
            $table->string('kind', 5);                    // view · up · down
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->char('visitor', 16)->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['key', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_feedback');
    }
};
