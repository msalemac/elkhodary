<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** FIX-128: أزرار المقاسات فوق صفحة القسم — الجنوط بالقطر · الكاوتش بالقطر ثم المقاس */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $t) {
            $t->json('size_bar')->nullable()->after('max_discount');
        });
        $set = fn (string $key, array $cfg) => DB::table('categories')->where('key', $key)->whereNull('parent_id')->update(['size_bar' => json_encode($cfg)]);
        $set('rims', ['enabled' => true, 'primary' => 'rim_diameter', 'secondary' => ['pcd'], 'show_secondary' => false, 'counts' => true, 'style' => 'gradient']);
        $set('tires', ['enabled' => true, 'primary' => 'tire_diameter', 'secondary' => ['tire_width', 'tire_ratio'], 'show_secondary' => true, 'counts' => true, 'style' => 'gradient']);
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('size_bar'));
    }
};
