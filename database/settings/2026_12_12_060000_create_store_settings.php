<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** STEP 21b: الموقع والتطبيق — القيم الافتراضية من الملف 01 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.help_bar_enabled', true);
        $this->migrator->add('store.help_bar_text', null);
        $this->migrator->add('store.mobile_nav_enabled', true);
        $this->migrator->add('store.review_url', 'https://g.page/r/CWMiKhg8dkH7EBM/review');
        $this->migrator->add('store.sold_mode', 'show');
        $this->migrator->add('store.callback_time_enabled', true);
        $this->migrator->add('store.pwa_enabled', true);
        $this->migrator->add('store.pwa_name', 'مركز الخضري');
        $this->migrator->add('store.pwa_short_name', 'الخضري');
        $this->migrator->add('store.pwa_theme_color', '#e31e24');
        $this->migrator->add('store.pwa_background_color', '#ffffff');
        $this->migrator->add('store.pwa_icon', null);
        $this->migrator->add('store.pwa_install_prompt', true);
    }
};
