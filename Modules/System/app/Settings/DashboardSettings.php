<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

/** FIX-136: أزرار الدخول السريع في صفحة البداية بتاعة اللوحة */
class DashboardSettings extends Settings
{
    public bool $quick_enabled = true;

    /** [{target: كلاس الشاشة, label: ?اسم بديل, icon: ?, color: ?, visible: bool}] */
    public array $quick_links = [];

    public static function group(): string
    {
        return 'dashboard';
    }
}
