<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * ألوان الهوية المتفق عليها (04 — المرحلة 1): أحمر وكحلي وأبيض.
 * بيتغيّر بس لو القيمة لسه هي الافتراضية القديمة (ما يلمسش أي تعديل من اللوحة).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('appearance.primary_color', fn ($v) => $v === '#0E7490' ? '#C8102E' : $v);
        $this->migrator->update('appearance.secondary_color', fn ($v) => $v === '#F59E0B' ? '#1B2A4A' : $v);
    }
};
