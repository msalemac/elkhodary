<?php

namespace Modules\Catalog\Support\Fitment;

use Modules\Catalog\Http\Controllers\FitmentController;
use Modules\Catalog\Settings\FitmentSettings;

/**
 * FIX-69: صندوق "اختار لعربيتك" برّه الرئيسية و/fitment — الأماكن والاستثناءات من اللوحة.
 * المكان = اللي الصفحة بتعلنه (@section('fw_place')) أو من اسم المسار.
 */
final class Widget
{
    public const PLACES = [
        'categories' => 'فوق صفحات الأقسام (الجنوط والكاوتش …)',
        'item' => 'صفحة الصنف',
        'search' => 'صفحة البحث',
        'services' => 'صفحات الخدمات',
        'float' => 'زرار عائم في كل الصفحات (بيفتح الصندوق في نافذة)',
    ];

    public const ICON = ['sm' => 18, 'md' => 24, 'lg' => 32];

    public static function settings(): ?FitmentSettings
    {
        return rescue(fn () => app(FitmentSettings::class), null, false);
    }

    /** المكان من الصفحة نفسها، أو من اسم المسار */
    public static function place(?string $declared): ?string
    {
        if (filled($declared)) {
            return $declared;
        }
        $route = (string) request()->route()?->getName();

        return match (true) {
            $route === 'store.search' => 'search',
            str_starts_with($route, 'services.') => 'services',
            default => null,
        };
    }

    /** الصندوق فوق محتوى الصفحة؟ */
    public static function top(?string $declared): bool
    {
        $s = self::settings();
        if (! $s || ! $s->finder_enabled || self::own() || self::match($s->widget_exclude)) {
            return false;
        }
        $place = self::place($declared);

        return ($place && in_array($place, $s->widget_places, true)) || self::match($s->widget_include);
    }

    /** الزرار العائم */
    public static function float(): bool
    {
        $s = self::settings();

        return $s && $s->finder_enabled && in_array('float', $s->widget_places, true) && ! self::own() && ! self::match($s->widget_exclude);
    }

    /** بيانات الصندوق (نفس بتاع الرئيسية) */
    public static function data(): ?array
    {
        $s = self::settings();
        $makes = rescue(fn () => FitmentController::makes(), [], false);

        return $s && $makes ? ['makes' => $makes, 'tabs' => $s->tabs, 'icon' => self::ICON[$s->widget_icon] ?? 24, 'new_tab' => $s->widget_new_tab] : null;
    }

    /** /fitment وأدواته عندهم الصندوق أصلًا */
    private static function own(): bool
    {
        return str_starts_with((string) request()->route()?->getName(), 'fitment');
    }

    /** /services · /services/* · /about — بالمسار بعد الدومين */
    public static function match(array $patterns, ?string $path = null): bool
    {
        $path = '/' . trim(rawurldecode($path ?? request()->path()), '/');
        foreach ($patterns as $p) {
            $p = '/' . trim(trim((string) $p), '/');
            if ($p !== '/' || $path === '/') {
                if ($path === $p || fnmatch($p, $path)) {
                    return true;
                }
            }
        }

        return false;
    }
}
