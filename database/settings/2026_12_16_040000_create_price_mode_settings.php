<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** R-4: إعدادات وضع الأسعار — مقفول لحد ما تفعّله وتعمل رموز */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('price_mode.enabled', false);
        $this->migrator->add('price_mode.show_footer_icon', true);
        $this->migrator->add('price_mode.minutes', 5);
        $this->migrator->add('price_mode.max_attempts', 5);
        $this->migrator->add('price_mode.lock_minutes', 15);
        $this->migrator->add('price_mode.restrict_devices', false);
        $this->migrator->add('price_mode.allowed_ips', []);
    }
};
