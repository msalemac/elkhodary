<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-117: مربعات إضافية في شريط الأقسام — الخدمات وشغلنا جاهزين (تقدر تخفيهم) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.cat_bar_extra', [
            ['icon' => 'wrench', 'title' => 'الخدمات', 'url' => '/services', 'color' => '#D97706', 'visible' => true],
            ['icon' => 'images', 'title' => 'شغلنا', 'url' => '/our-work', 'color' => '#0284C7', 'visible' => true],
        ]);
    }
};
