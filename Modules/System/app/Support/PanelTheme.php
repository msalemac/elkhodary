<?php

namespace Modules\System\Support;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\FontProviders\GoogleFontProvider;
use Modules\System\Settings\AppearanceSettings;

/**
 * 🎨 شكل اللوحة من الإعدادات ← المظهر (تاب "اللوحة"):
 * الخط وحجمه · استدارة الحواف · الظلال · شكل الأيقونات (مربع ملوّن / خلفية فاتحة / أيقونة بس) · لون كل مجموعة.
 *
 * كله CSS بيتحط آخر الـ <head> (من غير build)، ومبني على كلاسات Filament (fi-…)
 * ← أي شاشة أو موديول جديد بياخد الشكل لوحده.
 */
final class PanelTheme
{
    public const SIZES = ['sm' => 'صغير', 'md' => 'متوسط', 'lg' => 'كبير', 'xl' => 'كبير جدًا'];

    public const RADII = ['sharp' => 'حادة', 'medium' => 'متوسطة', 'round' => 'دائرية'];

    public const SHADOWS = ['none' => 'بدون', 'soft' => 'ناعمة', 'strong' => 'بارزة'];

    public const ICON_STYLES = [
        'tile' => 'مربع ملوّن بظل (بارزة)',
        'soft' => 'خلفية فاتحة بلون المجموعة',
        'plain' => 'أيقونة ملوّنة بس',
    ];

    public const DEFAULTS = [
        'panel_font' => 'cairo',
        'panel_font_size' => 'md',
        'panel_radius' => 'medium',
        'panel_shadow' => 'soft',
        'panel_icon_style' => 'tile',
        'panel_icon_weight' => 'duotone',
        'panel_sidebar_collapsible' => true,
    ];

    private static ?array $theme = null;

    public static function theme(): array
    {
        return self::$theme ??= (function () {
            $s = rescue(fn () => app(AppearanceSettings::class)->toArray(), [], false);
            $t = [];
            foreach (self::DEFAULTS as $k => $v) {
                $t[$k] = $s[$k] ?? $v;
            }

            return $t;
        })();
    }

    public static function weight(): string
    {
        $w = self::theme()['panel_icon_weight'];

        return array_key_exists($w, Icons::WEIGHTS) ? $w : 'duotone';
    }

    /** بيتنادى مع كل طلب للوحة (Filament::serving): المجموعات + الخط + طي القائمة */
    public static function apply(): void
    {
        $panel = Filament::getCurrentPanel();
        if (! $panel) {
            return;
        }

        $panel->navigationGroups(Nav::filamentGroups())
            ->collapsibleNavigationGroups(true)
            ->sidebarCollapsibleOnDesktop((bool) self::theme()['panel_sidebar_collapsible'])
            // 🔔 STEP 13: جرس الإشعارات (المراجعة والرجوع والنشر…) — بيتحدّث كل 30 ثانية
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            // 🧭 الجولة التعريفية من قائمة المستخدم
            ->userMenuItems([
                // 👤 ACC-1: حسابي (الاسم واسم الدخول والإيميل وكلمة المرور)
                'account' => Action::make('account')->label('حسابي')->icon('heroicon-o-user-circle')
                    ->url(fn () => \Modules\System\Filament\Pages\MyAccount::getUrl()),
                'tour' => Action::make('tour')->label('الجولة التعريفية')->icon('heroicon-o-map')
                    ->url(fn () => Filament::getUrl() . '?tour=1'),
            ]);

        $font = AppearanceSettings::fonts()[self::theme()['panel_font']] ?? null;
        if ($font) {
            $panel->font($font, provider: GoogleFontProvider::class);
        }
    }

    public static function css(): string
    {
        try {
            $t = self::theme();
            $groups = Nav::groups();
        } catch (\Throwable) {
            return '';
        }

        $fs = ['sm' => 14, 'md' => 16, 'lg' => 17, 'xl' => 18][$t['panel_font_size']] ?? 16;
        [$r, $rl, $ri] = match ($t['panel_radius']) {
            'sharp' => ['.25rem', '.375rem', '.375rem'],
            'round' => ['1rem', '1.5rem', '9999px'],
            default => ['.5rem', '.875rem', '.625rem'],
        };
        $tileShadow = match ($t['panel_shadow']) {
            'none' => 'none',
            'strong' => '0 7px 16px color-mix(in srgb, var(--grp) 45%, transparent)',
            default => '0 4px 10px color-mix(in srgb, var(--grp) 30%, transparent)',
        };
        $cardShadow = match ($t['panel_shadow']) {
            'none' => 'none',
            'strong' => '0 2px 4px rgb(16 24 40 / .06), 0 12px 28px rgb(16 24 40 / .10)',
            default => '0 1px 2px rgb(16 24 40 / .05), 0 4px 12px rgb(16 24 40 / .05)',
        };
        $icon = match ($t['panel_icon_style']) {
            'soft' => 'background:color-mix(in srgb,var(--grp) 14%,transparent);color:var(--grp)!important;',
            'plain' => 'background:transparent;color:var(--grp)!important;padding:.2rem;',
            // UI-1: متدرّج بلون المجموعة (فاتح ← اللون ← غامق) بدل اللون الواحد
            default => "background:linear-gradient(135deg,color-mix(in srgb,var(--grp) 72%,#fff) 0%,var(--grp) 52%,color-mix(in srgb,var(--grp) 72%,#000) 100%);color:#fff!important;box-shadow:{$tileShadow},inset 0 1px 0 rgb(255 255 255/.28);",
        };

        $css = ":root{--elk-r:{$r};--elk-rl:{$rl};--elk-ri:{$ri}}html{font-size:{$fs}px}";

        // لون كل مجموعة (بالاسم الظاهر) — والعناصر من غير مجموعة بتاخد اللون الأساسي
        $css .= '.fi-sidebar{--grp:var(--primary-600)}';
        foreach ($groups as $g) {
            $color = Brand::hex($g['color'], '#64748B');
            foreach ([$g['label'], ...$g['aliases']] as $label) {
                $sel = '.fi-sidebar-group[data-group-label="' . addcslashes($label, '"\\') . '"]';
                $css .= "{$sel}{--grp:{$color}}";
                if (! empty($g['numbered'])) {
                    $css .= "{$sel}{counter-reset:elk-step}{$sel} .fi-sidebar-item-label::before{counter-increment:elk-step;content:counter(elk-step) \". \";opacity:.55;font-weight:800}";
                }
            }
        }

        $css .= <<<CSS
.fi-sidebar-item-btn>.fi-icon{box-sizing:border-box;width:2.125rem;height:2.125rem;padding:.45rem;border-radius:var(--elk-ri);transition:transform .25s cubic-bezier(.34,1.56,.64,1),box-shadow .25s ease,filter .25s ease;{$icon}}
.fi-sidebar-item-btn:hover>.fi-icon{transform:scale(1.1) rotate(-6deg);filter:saturate(1.15);box-shadow:0 8px 18px color-mix(in srgb,var(--grp) 45%,transparent),inset 0 1px 0 rgb(255 255 255/.28)}
.fi-sidebar-item.fi-active>.fi-sidebar-item-btn>.fi-icon{box-shadow:0 0 0 3px color-mix(in srgb,var(--grp) 28%,transparent),0 6px 14px color-mix(in srgb,var(--grp) 40%,transparent)}
@media (prefers-reduced-motion:reduce){.fi-sidebar-item-btn>.fi-icon,.elk-ic{transition:none!important}.fi-sidebar-item-btn:hover>.fi-icon{transform:none}}
.fi-sidebar-item.fi-active>.fi-sidebar-item-btn{background:color-mix(in srgb,var(--grp) 11%,transparent)}
.fi-sidebar-item.fi-active>.fi-sidebar-item-btn>.fi-sidebar-item-label{color:color-mix(in srgb,var(--grp) 62%,#000);font-weight:700}
.dark .fi-sidebar-item.fi-active>.fi-sidebar-item-btn>.fi-sidebar-item-label{color:color-mix(in srgb,var(--grp) 60%,#fff)}
.fi-sidebar-item-btn{border-radius:var(--elk-r)}
.fi-sidebar-group-label{display:flex;align-items:center;gap:.5rem;font-weight:800;color:color-mix(in srgb,var(--grp) 66%,#000)}
.dark .fi-sidebar-group-label{color:color-mix(in srgb,var(--grp) 60%,#fff)}
.fi-sidebar-group-label::before{content:"";width:.5rem;height:.5rem;border-radius:9999px;background:var(--grp);flex:none}
.fi-section,.fi-ta-ctn,.fi-wi-stats-overview-stat,.fi-modal-window,.fi-dropdown-panel{border-radius:var(--elk-rl)}
.fi-section,.fi-ta-ctn,.fi-wi-stats-overview-stat{box-shadow:{$cardShadow}}
.fi-btn,.fi-input-wrp{border-radius:var(--elk-r)}
@media (min-width:64rem){
html{overflow:hidden}
body{height:100dvh;display:flex;flex-direction:column;overflow:hidden}
.fi-layout{flex:1;min-height:0}
.fi-main-ctn{height:100%;overflow-y:scroll;direction:ltr}
.fi-main-ctn>*{direction:rtl}
.fi-sidebar-nav{overflow-y:scroll;direction:ltr}
.fi-sidebar-nav>*{direction:rtl}
}
CSS;
        // FIX-65: على الكمبيوتر الصفحة بتتحرك جوه مكانها مش بشريط المتصفح. الشريطين ثابتين ودايمًا ظاهرين:
        // أقصى اليمين = القائمة (direction:ltr يحطّ الشريط يمين) · وجنبه = الصفحة. الموبايل والتابلت زي ما هم.

        return '<style id="elk-panel-theme">' . $css . '</style>';
    }
}
