<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * مظهر الموقع العام — الألوان والخط والوضع وأجزاء الهيدر والفوتر.
 * الموقع (المرحلة 4) بيقرا القيم دي ويحوّلها لـ CSS variables، فمفيش build عند أي تغيير.
 */
class AppearanceSettings extends Settings
{
    public string $primary_color;

    public string $secondary_color;

    /** تطبيق اللون الأساسي على لوحة التحكم كمان */
    public bool $panel_brand_colors;

    /** شكل كل الأيقونات في الموقع: duotone | fill | regular | bold | light (Icons::WEIGHTS) */
    public string $icon_style;

    /** مفتاح من fonts() */
    public string $font;

    /** light | dark | system */
    public string $theme_mode;

    /** زرار تبديل فاتح/غامق للزائر */
    public bool $theme_toggle;

    // شريط علوي (عرض، إعلان، مواعيد…)
    public bool $top_bar_enabled;

    public ?string $top_bar_text;

    public ?string $top_bar_link;

    // الفوتر
    public bool $footer_show_social;

    public bool $footer_show_hours;

    public bool $footer_show_map;

    public bool $footer_show_payments;   // FIX-76

    public bool $footer_show_review;     // FIX-76

    /** لو فاضي ← © السنة + اسم الموقع */
    public ?string $copyright_text;

    // ── شكل اللوحة (STEP 12a) — القيم الافتراضية في PanelTheme::DEFAULTS
    public string $panel_font;

    /** sm | md | lg | xl */
    public string $panel_font_size;

    /** sharp | medium | round */
    public string $panel_radius;

    /** none | soft | strong */
    public string $panel_shadow;

    /** tile | soft | plain */
    public string $panel_icon_style;

    /** وزن أيقونات اللوحة (Icons::WEIGHTS) */
    public string $panel_icon_weight;

    /** تصغير القائمة لأيقونات بس على الكمبيوتر */
    public bool $panel_sidebar_collapsible;

    /** لون كل مجموعة: ['items' => '#EA580C', …] — فاضي ← ألوان Nav الافتراضية */
    public array $panel_group_colors;

    // ── شكل الموقع (STEP 12a/12b)
    /** sm | md | lg | xl */
    public string $site_font_size;

    /** sharp | medium | round */
    public string $site_radius;

    /** none | soft | strong */
    public string $site_shadow;

    public static function fonts(): array
    {
        return [
            'cairo' => 'Cairo',
            'tajawal' => 'Tajawal',
            'ibm-plex-sans-arabic' => 'IBM Plex Sans Arabic',
            'almarai' => 'Almarai',
            'noto-kufi-arabic' => 'Noto Kufi Arabic',
            'readex-pro' => 'Readex Pro',
        ];
    }

    public static function themeModes(): array
    {
        return [
            'system' => 'حسب جهاز الزائر',
            'light' => 'فاتح',
            'dark' => 'غامق',
        ];
    }

    public static function group(): string
    {
        return 'appearance';
    }
}
