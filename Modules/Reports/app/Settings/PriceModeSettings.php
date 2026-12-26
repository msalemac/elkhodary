<?php

namespace Modules\Reports\Settings;

use Spatie\LaravelSettings\Settings;

/** 🔒 وضع الأسعار في المعرض (R-4) */
class PriceModeSettings extends Settings
{
    public bool $enabled;

    public bool $show_footer_icon;

    /** F-84: زرار 🔒 ظاهر فوق صفحات الأقسام والأصناف */
    public bool $show_lock_button = true;

    public int $minutes;

    public int $max_attempts;

    public int $lock_minutes;

    public bool $restrict_devices;

    /** @var list<string> */
    public array $allowed_ips;

    public static function group(): string
    {
        return 'price_mode';
    }
}
