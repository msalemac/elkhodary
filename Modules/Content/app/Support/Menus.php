<?php

namespace Modules\Content\Support;

use Illuminate\Support\Facades\Cache;
use Modules\Content\Models\MenuItem;

/**
 * القوائم الجاهزة للعرض: ['header' => [['label','url','new_tab','icon'], …], 'footer' => […]]
 * في الكاش لحد أي تعديل (عنصر أو صفحة).
 */
final class Menus
{
    public const CACHE_KEY = 'content:menus';

    private static ?array $menus = null;

    public static function all(): array
    {
        return self::$menus ??= rescue(fn () => Cache::rememberForever(self::CACHE_KEY, function () {
            $out = array_fill_keys(array_keys(MenuItem::menus()), []);

            MenuItem::query()->with('page')->where('is_visible', true)->orderBy('sort')->orderBy('id')->get()
                ->each(function (MenuItem $item) use (&$out) {
                    if ($href = $item->href()) {
                        $out[$item->menu][] = ['label' => $item->label, 'url' => $href, 'new_tab' => $item->new_tab, 'icon' => $item->icon];
                    }
                });

            return $out;
        }), [], false);
    }

    public static function flush(): void
    {
        self::$menus = null;
        Cache::forget(self::CACHE_KEY);
    }
}
