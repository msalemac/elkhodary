<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-69: صندوق "اختار لعربيتك" — أماكن الظهور والشكل (اللوحة ← اختار لعربيتك والمقاسات) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('fitment.widget_places', []);
        $this->migrator->add('fitment.widget_include', []);
        $this->migrator->add('fitment.widget_exclude', []);
        $this->migrator->add('fitment.widget_icon', 'md');
        $this->migrator->add('fitment.widget_new_tab', false);
    }
};
