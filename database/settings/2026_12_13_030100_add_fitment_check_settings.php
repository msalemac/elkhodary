<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** STEP 24: الفحص الأسبوعي لتحديثات بيانات العربيات */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('fitment.update_available', false);
        $this->migrator->add('fitment.remote_checked_at', null);
    }
};
