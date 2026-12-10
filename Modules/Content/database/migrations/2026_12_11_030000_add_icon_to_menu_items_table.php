<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('icon', 60)->nullable()->after('label');   // heroicon-o-…
        });

        // أيقونات للصفحات الأساسية اللي اتعملت قبل كده
        $icons = [
            'من-نحن' => 'heroicon-o-information-circle',
            'الضمان-والاستبدال' => 'heroicon-o-shield-check',
            'سياسة-الخصوصية' => 'heroicon-o-lock-closed',
        ];
        foreach ($icons as $slug => $icon) {
            $pageId = DB::table('pages')->where('slug', $slug)->value('id');
            if ($pageId) {
                DB::table('menu_items')->where('page_id', $pageId)->whereNull('icon')->update(['icon' => $icon]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
};
