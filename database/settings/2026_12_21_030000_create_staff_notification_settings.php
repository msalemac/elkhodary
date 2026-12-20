<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** N-1: إشعارات الموظفين — فاضي = زي ما كان (الجرس لكل اللي يشوف الشاشة + المطوّر) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('staff_notifications.rules', []);
    }
};
