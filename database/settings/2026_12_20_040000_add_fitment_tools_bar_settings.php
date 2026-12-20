<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-70: شريط أدوات المقاسات (اقرا كاوتشك · الحاسبة · قارن مقاسين) — الترتيب والأماكن والشكل */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('fitment.tools_tabs', ['read', 'calculator', 'compare']);
        $this->migrator->add('fitment.tools_places', []);
        $this->migrator->add('fitment.tools_icon', 'md');
        $this->migrator->add('fitment.tools_new_tab', false);
    }
};
