<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-137: أدوات المقاسات بباسورد — اتفعّلت بباسورد مبدئي (غيّره من: الإعدادات ← اختار لعربيتك ← قفل أدوات المقاسات) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('fitment.tools_locked', true);
        $this->migrator->add('fitment.tools_password', \Illuminate\Support\Facades\Hash::make('112233'));
        $this->migrator->add('fitment.tools_unlock_hours', 12);
    }
};
