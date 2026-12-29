<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-119: قايمة الهيدر ظاهرة على الموبايل في كل الصفحات (زي صفحة الصنف) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.header_tabs_mobile', true);
    }
};
