<?php

use Illuminate\Support\Str;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-124: مفتاح رابط المراقبة — عشوائي، بيتغيّر من اللوحة */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('backup.health_key', Str::random(32));
    }
};
