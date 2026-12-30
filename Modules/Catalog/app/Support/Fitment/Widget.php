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
        'categories_line' => 'سطر صغير في صفحات الأقسام (تحت العنوان) — بدل الصندوق الكبير',   // FIX-92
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

    /** FIX-92: سطر صغير "اختار لعربيتك" تحت عنوان القسم — بدل الصندوق اللي كان بيزق العنوان لتحت على الموبايل */
    public static function line(string $place = 'categories'): bool
    {
        $s = self::settings();

        return $s && $s->finder_enabled && in_array($place . '_line', $s->widget_places, true)
            && ! self::match($s->widget_exclude) && ! self::top($place);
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

    // ── FIX-70: شريط أدوات المقاسات
    public const TOOLS = [
        'read' => ['route' => 'fitment.read', 'icon' => 'magnifying-glass', 'label' => ['fit.read', 'اقرا كاوتشك'], 'sub' => ['fit.read.sub', 'اعرف مقاسك من جنب الكاوتش'], 'color' => '#16A34A'],
        'calculator' => ['route' => 'fitment.calculator', 'icon' => 'calculator', 'label' => ['fit.calc', 'حاسبة المقاسات'], 'sub' => ['fit.calc.sub', 'القطر والفرق في العداد'], 'color' => '#7C3AED'],
        'compare' => ['route' => 'fitment.compare', 'icon' => 'scales', 'label' => ['fit.compare', 'قارن مقاسين'], 'sub' => ['fit.compare.sub', 'الفرق بالرسمة والأرقام'], 'color' => '#0284C7'],
    ];

    public const TOOLS_PLACES = [
        'categories' => 'فوق صفحات الأقسام',
        'item' => 'صفحة الصنف',
        'search' => 'صفحة البحث',
        'services' => 'صفحات الخدمات',
    ];

    /** FIX-137: الأدوات مقفولة بباسورد على الزائر ده؟ (القفل شغال + فيه باسورد + الجهاز ما فتحهاش) */
    public static function toolsLocked(): bool
    {
        $s = self::settings();
        if (! $s || ! $s->tools_locked || blank($s->tools_password)) {
            return false;
        }
        $u = session('tools_unlock');

        return ! (is_array($u) && hash_equals(self::unlockSig($s), (string) ($u['sig'] ?? '')) && (int) ($u['until'] ?? 0) > time());
    }

    /** بصمة الباسورد الحالي — باسورد جديد = أي جهاز كان فاتح يتقفل تاني */
    private static function unlockSig(FitmentSettings $s): string
    {
        return hash_hmac('sha256', 'tools|' . $s->tools_password, (string) config('app.key'));
    }

    public static function unlockTools(): void
    {
        $s = self::settings();
        session()->put('tools_unlock', ['sig' => self::unlockSig($s), 'until' => time() + max(1, (int) $s->tools_unlock_hours) * 3600]);
    }

    /** الأدوات اللي تظهر بالترتيب: [key => [...]] — فاضي لو الأدوات مقفولة (أو مقفولة بباسورد على الزائر ده) */
    public static function tools(bool $evenIfLocked = false): array
    {
        $s = self::settings();
        if (! $s || ! $s->tools_enabled || (! $evenIfLocked && self::toolsLocked())) {
            return [];
        }
        $out = [];
        foreach ($s->tools_tabs ?: array_keys(self::TOOLS) as $k) {
            if (isset(self::TOOLS[$k]) && \Illuminate\Support\Facades\Route::has(self::TOOLS[$k]['route'])) {
                $out[$k] = self::TOOLS[$k];
            }
        }

        return $out;
    }

    /** الشريط في المكان ده؟ (صفحات الأدوات نفسها بتعرضه دايمًا) */
    public static function toolsAt(?string $place): bool
    {
        $s = self::settings();

        return $s && $place && in_array($place, $s->tools_places, true) && ! self::match($s->widget_exclude) && self::tools();
    }

    /** شريط لوحده فوق الصفحة (F-80: مابقاش بيظهر تحت صندوق "اختار لعربيتك") */
    public static function toolsAlone(?string $declared): bool
    {
        return self::toolsAt(self::place($declared));
    }
}
