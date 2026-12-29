<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-106: المعرض — أيقونات الأقسام (تظهر/تستخبى) + الأقسام اللي تظهر فيه (فاضي = الكل) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.shop_tiles', true);
        $this->migrator->add('store.shop_categories', []);
    }
};
