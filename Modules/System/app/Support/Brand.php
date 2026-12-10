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

            $palette = Color::hex(static::hex($look->primary_color, self::DEFAULT_PRIMARY));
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
