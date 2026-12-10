<?php

namespace Modules\System\Support;

/**
 * أسماء الأدوار الأساسية وأسماءها بالعربي — مكان واحد يرجعله أي كود.
 * الأدوار نفسها (وصلاحياتها) بتتعدّل من اللوحة ← الأدوار.
 */
final class Roles
{
    public const MANAGER = 'manager';

    public const DATA_ENTRY = 'data_entry';

    /** دور المطوّر (root) — من config/filament-shield.php */
    public static function developer(): string
    {
        return (string) config('filament-shield.super_admin.name', 'developer');
    }

    public static function labels(): array
    {
        return [
            self::developer() => 'مطوّر',
            self::MANAGER => 'مدير',
            self::DATA_ENTRY => 'إدخال بيانات',
        ];
    }

    public static function label(?string $name): string
    {
        return self::labels()[$name] ?? (string) $name;
    }
}
