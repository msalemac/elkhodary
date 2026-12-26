<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\Storage;
use Modules\System\Models\CustomIcon;

/** D-4: أيقوناتي — 3 أيقونات تجريبية (SVG) عشان اختيار الأيقونة يبان فيه "⭐ أيقوناتي" */
final class IconsDemo
{
    private const ICONS = [
        'demo-rim' => ['تجريبي — جنط', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="29" fill="#dc2626"/><circle cx="32" cy="32" r="21" fill="#fff"/><circle cx="32" cy="32" r="7" fill="#dc2626"/><g fill="#dc2626"><circle cx="32" cy="17" r="3.5"/><circle cx="46" cy="27" r="3.5"/><circle cx="41" cy="44" r="3.5"/><circle cx="23" cy="44" r="3.5"/><circle cx="18" cy="27" r="3.5"/></g></svg>'],
        'demo-tire' => ['تجريبي — كاوتش', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="29" fill="#18181b"/><circle cx="32" cy="32" r="16" fill="#a1a1aa"/><circle cx="32" cy="32" r="6" fill="#18181b"/><g stroke="#52525b" stroke-width="3"><path d="M32 3v8M32 53v8M3 32h8M53 32h8"/></g></svg>'],
        'demo-badge' => ['تجريبي — ضمان', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><path d="M32 4l24 9v17c0 15-10 26-24 30C18 56 8 45 8 30V13z" fill="#16a34a"/><path d="M21 32l8 8 15-16" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>'],
    ];

    public static function seed(?\Illuminate\Console\Command $cmd = null): void
    {
        foreach (self::ICONS as $key => [$name, $svg]) {
            $path = "icons/{$key}.svg";
            Storage::disk('public')->put($path, $svg);
            Demo::firstOrCreate(CustomIcon::class, ['key' => $key], ['name' => $name, 'path' => $path]);
        }
        $cmd?->line('   3 أيقونات في أيقوناتي');
    }
}
