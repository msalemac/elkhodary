<?php

namespace Modules\Fleet\Settings;

use Spatie\LaravelSettings\Settings;

/** 🚚 الشركات والأساطيل (L-2) */
class FleetSettings extends Settings
{
    public bool $enabled;

    public ?string $title;

    public ?string $intro;

    /** @var list<string> */
    public array $points;

    public static function group(): string
    {
        return 'fleet';
    }

    public static function on(): bool
    {
        return (bool) rescue(fn () => app(self::class)->enabled, false, false);
    }
}
