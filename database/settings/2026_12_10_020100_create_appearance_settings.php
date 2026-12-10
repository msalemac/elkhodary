<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // ألوان مبدئية — بتتغيّر من الإعدادات ← المظهر
        $this->migrator->add('appearance.primary_color', '#0E7490');
        $this->migrator->add('appearance.secondary_color', '#F59E0B');
        $this->migrator->add('appearance.font', 'cairo');
        $this->migrator->add('appearance.theme_mode', 'system');
        $this->migrator->add('appearance.theme_toggle', true);
        $this->migrator->add('appearance.top_bar_enabled', false);
        $this->migrator->add('appearance.top_bar_text', null);
        $this->migrator->add('appearance.top_bar_link', null);
        $this->migrator->add('appearance.footer_show_social', true);
        $this->migrator->add('appearance.footer_show_hours', true);
        $this->migrator->add('appearance.footer_show_map', false);
        $this->migrator->add('appearance.copyright_text', null);
    }
};
