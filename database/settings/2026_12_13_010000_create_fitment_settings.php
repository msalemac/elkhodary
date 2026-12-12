<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** STEP 22: أدوات المقاسات — الحدود من الملف 01 §9.4 (ممتاز ≤ 1.5٪ · مقبول ≤ 3٪) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('fitment.tools_enabled', true);
        $this->migrator->add('fitment.tolerance_excellent', 1.5);
        $this->migrator->add('fitment.tolerance_max', 3.0);
        $this->migrator->add('fitment.show_stock', true);
        $this->migrator->add('fitment.width_range', 40);
    }
};
