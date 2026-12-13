<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CLOSE-2 (01 §15): مسار الاستفسار الكامل — جديد ← اتكلّمنا ← اتسعّر ← اتباع / ضاع (+ السبب) · القناة
 * + wa_clicks: ضغطات واتساب من الموقع (الصفحة بس — من غير أي بيانات شخصية)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('channel', 20)->default('site')->after('source')->index();   // site · whatsapp · phone · walkin · social
            $table->string('lost_reason', 30)->nullable()->after('status');
            $table->string('lost_note', 300)->nullable()->after('lost_reason');
            $table->timestamp('priced_at')->nullable()->after('contacted_at');
            $table->timestamp('closed_at')->nullable()->after('priced_at');               // اتباع أو ضاع
        });
        // "مقفول" القديم ← ضاع (سبب: قبل التحديث)
        DB::table('inquiries')->where('status', 'closed')->update(['status' => 'lost', 'lost_reason' => 'old', 'closed_at' => DB::raw('updated_at')]);

        Schema::create('wa_clicks', function (Blueprint $table) {
            $table->id();
            $table->string('page', 20)->index();             // item · category · home · fitment · contact · other
            $table->string('path', 200)->nullable();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->char('visitor', 16)->nullable();          // بصمة يومية مجهولة (من غير IP)
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_clicks');
        DB::table('inquiries')->whereIn('status', ['priced', 'won', 'lost'])->update(['status' => 'closed']);
        Schema::table('inquiries', fn (Blueprint $table) => $table->dropColumn(['channel', 'lost_reason', 'lost_note', 'priced_at', 'closed_at']));
    }
};
