<?php

namespace Modules\System\Support;

use Filament\Facades\Filament;
use Modules\System\Settings\DashboardSettings;
use Throwable;

/** FIX-136: أزرار الدخول السريع — الهدف شاشة من اللوحة (قايمتها)، والظهور حسب صلاحيات الموظف */
class QuickLinks
{
    /** كل الشاشات اللي ينفع تبقى زرار: [class => "الاسم — المجموعة"] */
    public static function targets(): array
    {
        $panel = Filament::getPanel('admin');
        $out = [];
        foreach (array_merge($panel->getResources(), $panel->getPages()) as $class) {
            try {
                $group = (string) $class::getNavigationGroup();
                if ($group === '') {
                    continue;
                }
                $out[$class] = trim(strip_tags((string) $class::getNavigationLabel())) . ' — ' . Nav::label($group);
            } catch (Throwable) {
            }
        }
        asort($out);

        return $out;
    }

    /** الأزرار اللي الموظف ده يشوفها (بالترتيب) */
    public static function forUser(): array
    {
        $s = rescue(fn () => app(DashboardSettings::class), null, false);
        if (! $s || ! $s->quick_enabled) {
            return [];
        }
        $groups = Nav::groups();
        $out = [];
        foreach ($s->quick_links as $l) {
            $class = $l['target'] ?? null;
            if (! ($l['visible'] ?? true) || ! $class || ! class_exists($class)) {
                continue;
            }
            try {
                // حسب الصلاحيات + الشاشة نفسها شغالة (موديول مقفول = مش في القايمة = مفيش زرار)
                if (! $class::canAccess() || ! $class::shouldRegisterNavigation()) {
                    continue;
                }
                $group = (string) $class::getNavigationGroup();
                $out[] = [
                    'label' => filled($l['label'] ?? null) ? $l['label'] : trim(strip_tags((string) $class::getNavigationLabel())),
                    'url' => $class::getUrl(),
                    'icon' => filled($l['icon'] ?? null) ? Nav::icon($l['icon']) : ($class::getNavigationIcon() ?: 'heroicon-o-squares-2x2'),
                    'color' => filled($l['color'] ?? null) ? $l['color'] : ($groups[$group]['color'] ?? '#2563EB'),
                    'group' => $groups[$group]['label'] ?? null,
                ];
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $out;
    }
}
