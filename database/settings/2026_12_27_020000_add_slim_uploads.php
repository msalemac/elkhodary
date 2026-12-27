<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-91: تصغير صور الواجهة وقت الرفع (لوجو · أقسام · خدمات · فريق · إعلانات · ماركات · عروض) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('media.slim_uploads', true);
    }
};
