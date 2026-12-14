<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** HELP-1: "اتراجع ✓" على الشرح اللي عليه 👎 — الملاحظات اللي بعدها بس هي اللي بتظهر في الصندوق */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('help_entries', 'reviewed_at')) {
            Schema::table('help_entries', function (Blueprint $table) {
                $table->timestamp('reviewed_at')->nullable()->after('in_code');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('help_entries', 'reviewed_at')) {
            Schema::table('help_entries', fn (Blueprint $table) => $table->dropColumn('reviewed_at'));
        }
    }
};
