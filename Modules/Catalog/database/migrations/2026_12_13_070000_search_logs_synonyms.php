<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CLOSE-3 (01 §11): سجل بحث الموقع + المرادفات
 *   search_logs: الكلمة · نوعها · عدد النتايج · بصمة يومية مجهولة (من غير IP) — كود التاجر بيتسجّل "[كود تاجر]" بس
 *   search_synonyms: كلمة ← كلمات بنفس المعنى (جنط = جنوط = rim)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_logs', function (Blueprint $table) {
            $table->id();
            $table->string('q', 80);
            $table->string('kind', 12)->index();      // code · supplier · size · pcd · rim · name
            $table->unsignedInteger('results')->default(0);
            $table->boolean('is_staff')->default(false);
            $table->char('visitor', 16)->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['q', 'created_at']);
        });

        Schema::create('search_synonyms', function (Blueprint $table) {
            $table->id();
            $table->string('term', 60)->unique();      // الكلمة الأساسية
            $table->string('words', 400);              // المرادفات بفواصل
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        $rows = [
            ['جنط', 'جنوط, جنط, rim, rims, wheel, wheels'],
            ['كاوتش', 'كاوتشات, إطار, اطار, إطارات, اطارات, tire, tires, tyre, tyres'],
            ['صامولة', 'صواميل, صامولة, nut, nuts, lug'],
            ['فلانشة', 'فلانشات, سبيسر, spacer, spacers, adapter'],
            ['رينج', 'دبلة, حلقة سنتر, hub ring, ring'],
            ['ميشلان', 'michelin'], ['بريدجستون', 'bridgestone'], ['هانكوك', 'hankook'], ['بيريللي', 'pirelli, بيريلي'],
            ['كونتيننتال', 'continental'], ['يوكوهاما', 'yokohama'], ['تويو', 'toyo'], ['فالكن', 'falken'], ['دنلوب', 'dunlop'],
            ['مستعمل', 'استيراد, مستورد, used'],
        ];
        DB::table('search_synonyms')->insert(array_map(fn ($r) => ['term' => $r[0], 'words' => $r[1], 'is_active' => true, 'created_at' => $now, 'updated_at' => $now], $rows));
    }

    public function down(): void
    {
        Schema::dropIfExists('search_synonyms');
        Schema::dropIfExists('search_logs');
    }
};
