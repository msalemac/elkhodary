<?php

namespace Modules\System\Support;

use Filament\Support\Colors\Color;
use Illuminate\Support\Facades\Storage;
use Modules\System\Settings\AppearanceSettings;
use Modules\System\Settings\ContactSettings;
use Modules\System\Settings\GeneralSettings;

/**
 * بيانات الهوية في مكان واحد (الإيميلات، اللوحة، والموقع بعدين).
 * أي خطأ (الإعدادات لسه مش متعملة) ← قيم آمنة.
 */
final class Brand
{
    public const DEFAULT_PRIMARY = '#C8102E';

    public const DEFAULT_SECONDARY = '#1B2A4A';

    public static function data(): array
    {
        // تحميل فعلي جوه rescue (#36): إعداد ناقص ← القيم الافتراضية بدل ما الإيميل يقع
        $load = fn (string $class) => rescue(function () use ($class) {
            $settings = app($class);
            $settings->toArray();

            return $settings;
        }, null, true);
        $general = $load(GeneralSettings::class);
        $look = $load(AppearanceSettings::class);
        $contact = $load(ContactSettings::class);

        $logo = $general?->logo_light;

        $phones = collect($contact?->phones ?? [])->filter(fn ($p) => ! empty($p['visible']) && ! empty($p['number']))
            ->pluck('number')->take(2)->all();

        return [
            'name' => $general?->site_name ?: config('app.name'),
            'tagline' => $general?->tagline,
            'logo_url' => $logo ? Storage::disk('public')->url($logo) : null,
            'primary' => static::hex($look?->primary_color, self::DEFAULT_PRIMARY),
            'secondary' => static::hex($look?->secondary_color, self::DEFAULT_SECONDARY),
            'address' => $contact?->address,
            'phones' => $phones,
            'url' => rtrim((string) config('app.url'), '/'),
        ];
    }

    public static function hex(?string $value, string $fallback): string
    {
        return is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value) ? strtoupper($value) : $fallback;
    }

    /**
     * FIX-89: لون خلفية لكلام أبيض — لو اللون اللي اتختار في اللوحة فاتح (أخضر/برتقالي)
     * بيتغمّق درجة درجة لحد ما الأبيض يتقري (تباين 4.5:1 على الأقل). اللون الأصلي في اللوحة ما بيتغيّرش.
     */
    public static function forWhiteText(?string $value, string $fallback = '#E31E24'): string
    {
        $hex = self::hex($value, $fallback);
        [$r, $g, $b] = array_map('hexdec', str_split(substr($hex, 1), 2));
        $lum = function (float $r, float $g, float $b): float {
            $f = fn ($v) => ($v /= 255) <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;

            return 0.2126 * $f($r) + 0.7152 * $f($g) + 0.0722 * $f($b);
        };
        for ($i = 0; $i < 20 && 1.05 / ($lum($r, $g, $b) + 0.05) < 4.5; $i++) {
            [$r, $g, $b] = [$r * 0.92, $g * 0.92, $b * 0.92];
        }

        return sprintf('#%02X%02X%02X', (int) round($r), (int) round($g), (int) round($b));
    }

    /**
     * UI-1: لون اللوحة الأساسي اللي Filament بيحسب منه شكل الزراير (خلفية غامقة وكلام أبيض للألوان الغامقة).
     * لو اتسجّل لون فاتح (Amber) والـ CSS قلبه أحمر ← الزراير كانت بتطلع سلمون وكلامها بني (مقروءة بالعافية).
     */
    public static function panelPrimary(): array
    {
        return rescue(function () {
            $look = app(AppearanceSettings::class);

            if (! ($look->panel_brand_colors ?? false)) {
                return Color::Amber;
            }
            $hex = static::hex($look->primary_color, self::DEFAULT_PRIMARY);
            // الزرار = 600 والـ hover = 500، والاتنين لازم الأبيض عليهم ≥ 4.5 وإلا Filament بيرجع لزرار فاتح بكلام غامق.
            // فـ 500 = لون البراند نفسه، و600 = أغمق منه 14% (array_replace مش [...]: الـ spread بيعيد ترقيم المفاتيح)
            $rgb = sscanf($hex, '#%02x%02x%02x');
            $dark = vsprintf('#%02X%02X%02X', array_map(fn (int $c): int => (int) round($c * .86), $rgb));

            return array_replace(Color::hex($hex), [500 => $hex, 600 => $dark]);
        }, Color::Amber, false);
    }

    /**
     * ألوان اللوحة من إعدادات المظهر: CSS بيغيّر متغيرات primary بتاعة Filament.
     * بيتحط آخر الـ <head> فبيكسب على ألوان الـ Panel الافتراضية.
     */
    public static function panelStyle(): string
    {
        try {
            $look = app(AppearanceSettings::class);
            if (! ($look->panel_brand_colors ?? false)) {
                return '';
            }

            $palette = static::panelPrimary();
        } catch (\Throwable) {
            return '';
        }

        $vars = '';
        foreach ($palette as $shade => $value) {
            $vars .= "--primary-{$shade}:{$value};";
        }

        return "<style>:root,.dark{{$vars}}</style>";
    }
}
