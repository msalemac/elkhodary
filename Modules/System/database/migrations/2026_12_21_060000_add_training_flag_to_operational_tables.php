<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\System\Support\TrainingGuard;

/** TR-1: وضع التدريب لكل الأقسام — عمود is_training لكل جدول تشغيلي */
return new class extends Migration
{
    public function up(): void
    {
        foreach (TrainingGuard::TABLES as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'is_training')) {
                Schema::table($table, fn (Blueprint $t) => $t->boolean('is_training')->default(false)->index());
            }
        }
    }

    public function down(): void
    {
        foreach (TrainingGuard::TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'is_training')) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->dropIndex("{$table}_is_training_index");
                    $t->dropColumn('is_training');
                });
            }
        }
    }
};
