<?php

namespace Modules\System\Support;

use Closure;
use Filament\Navigation\NavigationGroup;
use Modules\System\Settings\AppearanceSettings;

/**
 * 🧭 مجموعات اللوحة — مكان واحد لكل المجموعات (الاسم، اللون، الأيقونة، الترتيب، الوصف).
 *
 * أي شاشة:   getNavigationGroup() ← return Nav::group('gallery');
 *            getNavigationIcon()  ← return Nav::icon('package');     (اسم Phosphor)
 *
 * موديول جديد بمجموعة جديدة (في الـ ServiceProvider بتاعه):
 *   Nav::register('stock', ['label' => 'المخازن والأسعار', 'color' => '#CA8A04', 'icon' => 'warehouse', 'sort' => 30,
 *                                'desc' => 'الكميات والحركات والجرد']);
 *   ← بتظهر في القائمة بلونها، وكارت في الرئيسية، وخانة لونها في الإعدادات ← المظهر، لوحدها.
 *
 * أرقام الرئيسية:   Nav::stat('gallery', fn () => ['label' => '…', 'value' => 12, 'color' => 'warning', 'url' => '…']);
 * خطوات الإعداد:    Nav::step('gallery', 'الأقسام', fn () => Category::exists(), url);
 */
final class Nav
{
    /** المجموعات الأساسية — الترتيب: الشغل اليومي فوق، والإعدادات والنظام تحت ومقفولين */
    private static array $groups = [
        // نفس مجموعات الخطة (الملف 04 §6) — المجموعات اللي لسه موديولاتها ما اتعملتش (المخازن والأسعار، العملاء،
        // الخدمات، التقارير) بتتسجّل من موديولاتها بـ Nav::register() لما تتعمل.
        'gallery' => [
            'label' => 'المعرض', 'color' => '#EA580C', 'icon' => 'package', 'sort' => 10,
            'desc' => 'الأصناف والإضافة السريعة، والأقسام والحالات والماركات والخصائص.',
        ],
        'purchasing' => [
            'label' => 'المشتريات', 'color' => '#16A34A', 'icon' => 'truck', 'sort' => 20,
            'desc' => 'التجار (وفواتير الشراء في المرحلة 3).',
        ],
        'content' => [
            'label' => 'المحتوى', 'color' => '#0D9488', 'icon' => 'browsers', 'sort' => 50,
            'desc' => 'الرئيسية والصفحات والفيديوهات والسوشيال.',
        ],
        'appearance' => [
            'label' => 'المظهر', 'color' => '#DB2777', 'icon' => 'palette', 'sort' => 60,
            'desc' => 'الشكل والهوية والنصوص والقوائم والعلامة المائية.',
        ],
        'seo' => [
            'label' => 'السيو', 'color' => '#0891B2', 'icon' => 'magnifying-glass', 'sort' => 70, 'collapsed' => true,
            'desc' => 'إعدادات السيو والتتبع والتحويلات.',
        ],
        'settings' => [
            'label' => 'الإعدادات', 'color' => '#7C3AED', 'icon' => 'gear-six', 'sort' => 90, 'collapsed' => true,
            'desc' => 'التواصل والمواعيد والبريد.',
        ],
        'system' => [
            'label' => 'النظام', 'color' => '#475569', 'icon' => 'shield-check', 'sort' => 100, 'collapsed' => true,
            // مجموعة Shield (الأدوار) اسمها جاي من الحزمة ← بتاخد نفس اللون وتتحط بعد النظام
            'aliases' => ['إدارة الوصول'],
            'desc' => 'المستخدمين والصلاحيات والشروحات والسجل والبيانات التجريبية.',
        ],
    ];

    /** @var array<string, array<int, Closure>> */
    private static array $stats = [];

    /** @var array<string, array<int, array{label: string, done: Closure, url: Closure|string|null}>> */
    private static array $steps = [];

    /** @var array<int, Closure> أزرار سريعة فوق في الرئيسية */
    private static array $actions = [];

    public static function register(string $key, array $group): void
    {
        self::$groups[$key] = array_merge(self::$groups[$key] ?? [], $group);
    }

    /** المجموعات مترتّبة + ألوانها من الإعدادات (لو اتغيّرت) */
    public static function groups(): array
    {
        static $colors = null;
        $colors ??= rescue(fn () => (array) (app(AppearanceSettings::class)->panel_group_colors ?? []), [], false);

        $out = [];
        foreach (self::$groups as $key => $g) {
            $g['key'] = $key;
            $g['color'] = Brand::hex($colors[$key] ?? null, $g['color'] ?? '#64748B');
            $g['aliases'] ??= [];
            $g['sort'] ??= 99;
            $out[$key] = $g;
        }
        uasort($out, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        return $out;
    }

    public static function defaults(): array
    {
        return array_map(fn ($g) => $g['color'] ?? '#64748B', self::$groups);
    }

    /** اللي الشاشة بترجّعه في getNavigationGroup() */
    public static function group(string $key): string
    {
        return $key;
    }

    public static function label(string $key): string
    {
        return self::$groups[$key]['label'] ?? $key;
    }

    /** أيقونة Phosphor بالوزن المختار للوحة (ولو مش موجودة ← أيقونة عامة) */
    public static function icon(string $name): string
    {
        return Icons::component($name, PanelTheme::weight()) ?? 'heroicon-o-squares-2x2';
    }

    /** للـ Panel: المجموعات بأسمائها وترتيبها وحالة الطي */
    public static function filamentGroups(): array
    {
        $out = [];
        foreach (self::groups() as $key => $g) {
            $out[$key] = NavigationGroup::make($g['label'])->collapsed((bool) ($g['collapsed'] ?? false));
            foreach ($g['aliases'] as $alias) {
                $out[$alias] = NavigationGroup::make($alias)->collapsed((bool) ($g['collapsed'] ?? false));
            }
        }

        return $out;
    }

    /** المجموعة من اسمها الظاهر (للكروت في الرئيسية) */
    public static function byLabel(string $label): ?array
    {
        foreach (self::groups() as $g) {
            if ($g['label'] === $label || $g['key'] === $label || in_array($label, $g['aliases'], true)) {
                return $g;
            }
        }

        return null;
    }

    public static function stat(string $group, Closure $resolver): void
    {
        self::$stats[$group][] = $resolver;
    }

    /** أرقام الرئيسية (كل موديول بيضيف أرقامه) — أي خطأ ← بيتشال من غير ما يوقّع الصفحة */
    public static function stats(): array
    {
        $out = [];
        foreach (self::groups() as $key => $g) {
            foreach (self::$stats[$key] ?? [] as $resolver) {
                $stat = rescue($resolver, null, false);
                if (is_array($stat) && isset($stat['label'])) {
                    $out[] = $stat + ['group' => $key, 'color' => null, 'url' => null, 'value' => 0];
                }
            }
        }

        return $out;
    }

    public static function step(string $group, string $label, Closure $done, Closure|string|null $url = null): void
    {
        self::$steps[$group][] = compact('label', 'done', 'url');
    }

    /** خطوات الإعداد لمجموعة: [label, done, url] */
    public static function steps(string $group): array
    {
        return array_map(fn ($s) => [
            'label' => $s['label'],
            'done' => (bool) rescue($s['done'], false, false),
            'url' => $s['url'] instanceof Closure ? rescue($s['url'], null, false) : $s['url'],
        ], self::$steps[$group] ?? []);
    }

    /** زرار سريع في الرئيسية: Nav::action(fn () => can ? ['label' => '…', 'url' => '…', 'icon' => 'plus', 'group' => 'items'] : null) */
    public static function action(Closure $resolver): void
    {
        self::$actions[] = $resolver;
    }

    public static function actions(): array
    {
        $out = [];
        foreach (self::$actions as $resolver) {
            $a = rescue($resolver, null, false);
            if (is_array($a) && isset($a['label'], $a['url'])) {
                $out[] = $a + ['icon' => 'plus', 'group' => null];
            }
        }

        return $out;
    }
}
