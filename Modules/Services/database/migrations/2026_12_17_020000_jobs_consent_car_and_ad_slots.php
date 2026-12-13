<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * H-2:
 * - شغل ركّبناه: موافقة العميل على النشر (إجباري للظهور) + العربية (من بيانات العربيات) ← تظهر في نتيجة "اختار لعربيتك"
 * - أماكن الإعلانات المحجوزة (مقفولة لحد ما تفعّلها): تحت الهيدر · بين كروت القسم · صفحة الصنف · فوق الفوتر
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installed_jobs', function (Blueprint $table) {
            $table->boolean('consent')->default(false)->after('is_visible');
            $table->string('consent_note', 150)->nullable()->after('consent');
            $table->foreignId('car_id')->nullable()->after('car_label')->constrained('cars')->nullOnDelete();
        });
        // اللي كان منشور قبل H-2 كان بقرار الموظف — نعلّمه "موافق" عشان ما يختفيش فجأة (راجعه)
        DB::table('installed_jobs')->where('is_visible', true)->update(['consent' => true, 'consent_note' => 'قبل H-2 — راجع']);

        Schema::create('ad_slots', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique();            // header · category · item · footer
            $table->string('label', 80);
            $table->boolean('is_active')->default(false);
            $table->string('image')->nullable();             // كمبيوتر
            $table->string('image_mobile')->nullable();
            $table->string('url', 300)->nullable();
            $table->string('alt', 150)->nullable();
            $table->string('advertiser', 100)->nullable();   // داخلي
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamps();
        });
        $now = now();
        DB::table('ad_slots')->insert([
            ['key' => 'header', 'label' => 'تحت الهيدر (كل الصفحات)', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'category', 'label' => 'بين كروت القسم (بعد 6 كروت)', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'item', 'label' => 'صفحة الصنف (تحت التفاصيل)', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'footer', 'label' => 'فوق الفوتر (كل الصفحات)', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_slots');
        Schema::table('installed_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('car_id');
            $table->dropColumn(['consent', 'consent_note']);
        });
    }
};
