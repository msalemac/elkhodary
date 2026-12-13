<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** P-1: الإعدادات المالية (موديول Stock) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('finance.cost_method', 'avg');
        $this->migrator->add('finance.vat_enabled', true);
        $this->migrator->add('finance.vat_rate', 14.0);
        $this->migrator->add('finance.vat_in_cost', false);
        $this->migrator->add('finance.cost_alert_pct', 90);
        $this->migrator->add('finance.reservation_hours', 24);
        $this->migrator->add('finance.allow_negative', false);
    }
};
