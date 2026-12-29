<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-115: شريط أيقونات الأقسام — مقفول لحد ما تختار صفحات من اللوحة */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.cat_bar_places', []);
        $this->migrator->add('store.cat_bar_categories', []);
    }
};
