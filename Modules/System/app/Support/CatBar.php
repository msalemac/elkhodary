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

        return $tops->map(function (Category $c) use ($here) {
            $url = Storefront::categoryUrl($c);
            $u = rtrim(urldecode($url), '/');

            return [
                'name' => $c->name,
                'url' => $url,
                'image' => $c->image ? \Modules\Content\Support\Blocks::storageUrl($c->image) : null,
                'icon' => $c->icon ?: 'squares-four',
                'on' => $here === $u || str_starts_with($here, $u . '/'),
            ];
        })->all();
    }
}
