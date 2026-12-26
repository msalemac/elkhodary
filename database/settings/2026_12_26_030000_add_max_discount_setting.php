<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** F-84: أقصى خصم عام (٪) + زرار 🔒 فوق صفحات الأقسام والأصناف */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.max_discount', 0.0);
        $this->migrator->add('price_mode.show_lock_button', true);
    }
};
