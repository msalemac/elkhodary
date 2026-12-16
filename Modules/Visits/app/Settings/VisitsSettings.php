<?php

namespace Modules\Visits\Settings;

use Spatie\LaravelSettings\Settings;

/** 🚗 سجل العربية والزيارات (V-1) */
class VisitsSettings extends Settings
{
    public bool $enabled;

    public int $next_months;

    public int $next_km;

    public string $toe_unit;      // deg | mm

    public bool $show_readings;

    public ?string $report_note;

    public ?string $wa_template;

    // V-2
    public int $remind_days;

    public ?string $remind_template;

    public bool $feed_fitment;

    public static function group(): string
    {
        return 'visits';
    }

    public static function on(): bool
    {
        return (bool) rescue(fn () => app(self::class)->enabled, false, false);
    }

    public static function get(): ?self
    {
        return rescue(fn () => app(self::class), null, false);
    }
}
