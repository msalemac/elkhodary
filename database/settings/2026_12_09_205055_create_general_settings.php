<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.site_name', 'مركز الخضري');
        $this->migrator->add('general.tagline', 'الخضري بتاع الزوايا');
        $this->migrator->add('general.phone', null);
        $this->migrator->add('general.whatsapp', null);
        $this->migrator->add('general.email', null);
    }
};