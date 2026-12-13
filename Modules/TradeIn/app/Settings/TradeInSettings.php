<?php

namespace Modules\TradeIn\Settings;

use Spatie\LaravelSettings\Settings;

/** ♻️ بيع طقمك القديم (L-1) */
class TradeInSettings extends Settings
{
    public bool $enabled;

    public ?string $intro;

    public int $max_photos;

    public static function group(): string
    {
        return 'trade_in';
    }

    public static function on(): bool
    {
        return (bool) rescue(fn () => app(self::class)->enabled, false, false);
    }
}
