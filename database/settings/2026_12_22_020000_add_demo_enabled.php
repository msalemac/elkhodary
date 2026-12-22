<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-78: مفتاح تشغيل/إيقاف البيانات التجريبية (للمطوّر) — مقفول افتراضيًا */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('security.demo_enabled', false);
    }
};
