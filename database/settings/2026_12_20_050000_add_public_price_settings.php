<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** PV-1: السعر وكود التاجر للعميل — مقفولين افتراضيًا (زي ما كان) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.show_prices', false);
        $this->migrator->add('store.price_date', false);
        $this->migrator->add('store.show_supplier_code', false);
    }
};
