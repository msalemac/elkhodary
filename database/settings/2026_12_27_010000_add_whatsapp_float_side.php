<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-89: مكان زرار واتساب العائم — start = يمين (زي ما كان) · end = شمال فوق زرار "اختار لعربيتك" */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('contact.whatsapp_float_side', 'start');
    }
};
