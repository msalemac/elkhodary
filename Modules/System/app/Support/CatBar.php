<?php

namespace Modules\System\Support;

use Modules\Catalog\Models\Category;
use Modules\Catalog\Support\Storefront;
use Modules\System\Settings\StoreSettings;

/** FIX-115: شريط أيقونات الأقسام فوق الصفحات — الصفحات والأقسام من اللوحة (الموقع والتطبيق) */
class CatBar
{
    public const PLACES = [
        'home' => 'الرئيسية',
        'categories' => 'صفحات الأقسام (الجنوط، الكاوتش…)',
        'item' => 'صفحة الصنف',
        'search' => 'البحث',
        'services' => 'الخدمات',
        'work' => 'شغلنا',
        'contact' => 'تواصل معنا',
        'fitment' => 'اختار لعربيتك وأدوات المقاسات',
        'pages' => 'باقي الصفحات (من نحن، الشروط…)',
    ];

    /** FIX-117: ألوان الأقسام بالترتيب (المربعات الإضافية ليها لونها من اللوحة) */
    public const COLORS = ['#E31E24', '#2563EB', '#16A34A', '#7C3AED', '#D97706', '#0284C7', '#DB2777', '#0D9488'];

    /** المكان من الصفحة (fw_place) أو من اسم المسار — المعرض ليه أيقوناته الخاصة */
    public static function place(?string $declared): ?string
    {
        if (filled($declared)) {
            return $declared;
        }
        $route = (string) request()->route()?->getName();

        return match (true) {
            $route === 'home' => 'home',
            $route === 'store.search' => 'search',
            $route === 'store.contact' => 'contact',
            str_starts_with($route, 'services.') => 'services',
            str_starts_with($route, 'jobs.') => 'work',
            str_starts_with($route, 'fitment') => 'fitment',
            $route === '' => 'pages',
            default => null,
        };
    }

    /** الأقسام اللي تظهر هنا — فاضي = الشريط مش ظاهر */
    public static function items(?string $declared): array
    {
        $s = rescue(fn () => app(StoreSettings::class), null, false);
        $place = self::place($declared);
        if (! $s || ! $place || ! in_array($place, $s->cat_bar_places, true)) {
            return [];
        }
        $tops = Category::query()->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order')->get();
        $only = array_map('intval', $s->cat_bar_categories);
        if ($only) {
            $tops = $tops->whereIn('id', $only)->values();
        }
        $here = rtrim(urldecode(request()->url()), '/');
        $on = fn (string $url) => ($u = rtrim(urldecode(url($url)), '/')) !== rtrim(url('/'), '/') && ($here === $u || str_starts_with($here, $u . '/'));
        $out = $tops->values()->map(fn (Category $c, int $i) => [
            'name' => $c->name,
            'text' => $c->description,
            'url' => $url = Storefront::categoryUrl($c),
            'image' => $c->image ? \Modules\Content\Support\Blocks::storageUrl($c->image) : null,
            'icon' => $c->icon ?: 'squares-four',
            'color' => self::COLORS[$i % count(self::COLORS)],
            'on' => $on($url),
        ])->all();
        foreach ((array) $s->cat_bar_extra as $x) {   // FIX-117
            if (($x['visible'] ?? true) && filled($x['title'] ?? null) && filled($x['url'] ?? null)) {
                $out[] = ['name' => $x['title'], 'text' => $x['text'] ?? null, 'url' => $x['url'], 'image' => null,
                    'icon' => ($x['icon'] ?? null) ?: 'link', 'color' => self::color($x['color'] ?? null), 'on' => $on($x['url'])];
            }
        }

        return $out;
    }

    /** لون من اللوحة (#RRGGBB) وإلا الأحمر */
    private static function color(?string $c): string
    {
        return is_string($c) && preg_match('/^#[0-9a-f]{6}$/i', $c) ? $c : self::COLORS[0];
    }
}
