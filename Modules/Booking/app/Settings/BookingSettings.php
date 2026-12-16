<?php

namespace Modules\Booking\Settings;

use Spatie\LaravelSettings\Settings;

/** 📅 الحجز أونلاين (B-1) */
class BookingSettings extends Settings
{
    public bool $enabled;

    public int $default_capacity;

    public int $days_ahead;

    public bool $allow_today;

    /** @var list<int> 0 = الأحد … 5 = الجمعة · 6 = السبت */
    public array $closed_weekdays;

    public ?string $intro;

    public ?string $confirm_template;

    public static function group(): string
    {
        return 'booking';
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
