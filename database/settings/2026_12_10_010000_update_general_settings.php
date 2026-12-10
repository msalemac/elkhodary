<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * الهوية: التليفون والواتساب والإيميل اتنقلوا لـ "التواصل" (contact)
 * وإضافة الوصف واللوجو (فاتح/غامق) والأيقونة.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->delete('general.phone');
        $this->migrator->delete('general.whatsapp');
        $this->migrator->delete('general.email');

        $this->migrator->add('general.description', null);
        $this->migrator->add('general.logo_light', null);
        $this->migrator->add('general.logo_dark', null);
        $this->migrator->add('general.favicon', null);
    }
};
