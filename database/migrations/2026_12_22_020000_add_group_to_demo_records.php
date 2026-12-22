<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** FIX-78: كل سجل تجريبي يعرف مجموعته ← مسح مجموعة لوحدها */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_records', function (Blueprint $table) {
            $table->string('group', 40)->nullable()->after('kind')->index();
        });
        DB::table('demo_records')->where('kind', 'group')->update(['group' => DB::raw('record_type')]);
    }

    public function down(): void
    {
        Schema::table('demo_records', fn (Blueprint $table) => $table->dropColumn('group'));
    }
};
