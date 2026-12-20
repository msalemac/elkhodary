<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** A-1: التحقق بخطوتين — مقفول افتراضيًا (كل حاجة اختيارية) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('security.mfa_enabled', false);
        $this->migrator->add('security.mfa_required_roles', []);
    }
};
