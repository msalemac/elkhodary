<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-44: زرار "تحديث بيانات العربيات" بقى بيشتغل في الخلفية */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('fitment.import_requested', null);
        $this->migrator->add('fitment.import_requested_at', null);
    }
};
