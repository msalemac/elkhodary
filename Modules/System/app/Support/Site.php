<?php

namespace Modules\System\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\System\Settings\AppearanceSettings;
use Modules\System\Settings\ContactSettings;
use Modules\System\Settings\GeneralSettings;
use Modules\System\Settings\SeoSettings;
use Modules\System\Settings\SocialSettings;
use Modules\System\Settings\VideoSettings;

/**
 * كل بيانات الموقع العام من الإعدادات — مجهّزة للعرض ومتحفوظة طول الطلب.
 * الـ views بتاخدها كـ $site (View composer في SystemServiceProvider).
 */
final class Site
{
    private static ?array $data = null;

    public const DAYS = [
        'saturday' => 'السبت', 'sunday' => 'الأحد', 'monday' => 'الاثنين', 'tuesday' => 'الثلاثاء',
        'wednesday' => 'الأربعاء', 'thursday' => 'الخميس', 'friday' => 'الجمعة',
    ];

    /** فونتات Google لكل اختيار في المظهر */
    public const FONTS = [
        'cairo' => ['Cairo', 'Cairo:wght@400;600;700'],
        'tajawal' => ['Tajawal', 'Tajawal:wght@400;500;700'],
        'ibm-plex-sans-arabic' => ['IBM Plex Sans Arabic', 'IBM+Plex+Sans+Arabic:wght@400;500;700'],
        'almarai' => ['Almarai', 'Almarai:wght@400;700'],
        'noto-kufi-arabic' => ['Noto Kufi Arabic', 'Noto+Kufi+Arabic:wght@400;600;700'],
        'readex-pro' => ['Readex Pro', 'Readex+Pro:wght@400;500;700'],
    ];

    /** أيقونات السوشيال (Phosphor — نفس ستايل باقي الموقع) — اللي مش موجود بياخد أيقونة لينك */
    public const SOCIAL_ICONS = [
        'facebook' => 'facebook-logo', 'instagram' => 'instagram-logo', 'tiktok' => 'tiktok-logo',
        'youtube' => 'youtube-logo', 'x' => 'x-logo', 'snapchat' => 'snapchat-logo',
        'telegram' => 'telegram-logo', 'whatsapp_channel' => 'whatsapp-logo', 'threads' => 'threads-logo',
        'linkedin' => 'linkedin-logo', 'other' => 'link',
    ];

    /** FIX-120: رابط iframe للخريطة — embed من اللوحة لو https على جوجل، وإلا بحث بالاسم + العنوان */
    public static function mapFrame(?string $embed, ?string $name, ?string $address): ?string
    {
        if ($embed && preg_match('#^https://(www\.)?google\.[a-z.]+/maps/embed#i', $embed)) {
            return $embed;
        }
        $q = trim(($name ?? '') . ' ' . ($address ?? ''));

        return filled($address) ? 'https://maps.google.com/maps?q=' . rawurlencode($q) . '&z=15&output=embed' : null;
    }

    /** FIX-113: "أخرى" بتاخد أيقونة من الرابط (واتساب · خرايط جوجل · جوجل) بدل أيقونة الرابط العامة */
    public static function socialIcon(string $platform, string $url): string
    {
        if ($platform !== 'other' && isset(self::SOCIAL_ICONS[$platform])) {
            return self::SOCIAL_ICONS[$platform];
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        return match (true) {
            str_contains($host, 'wa.me'), str_contains($host, 'whatsapp') => 'whatsapp-logo',
            str_starts_with($host, 'maps.'), str_contains($host, 'goo.gl') && str_starts_with($path, '/maps'), str_contains($path, '/maps') && str_contains($host, 'google') => 'map-pin',
            str_contains($host, 'g.page'), str_contains($host, 'share.google'), str_contains($host, 'google.') => 'google-logo',
            str_contains($host, 'facebook.com'), str_contains($host, 'fb.com') => 'facebook-logo',
            str_contains($host, 'instagram.com') => 'instagram-logo',
            str_contains($host, 'tiktok.com') => 'tiktok-logo',
            str_contains($host, 'youtube.com'), str_contains($host, 'youtu.be') => 'youtube-logo',
            default => 'link',
        };
    }

    public static function data(): array
    {
        return self::$data ??= self::build();
    }

    public static function flush(): void
    {
        self::$data = null;
    }

    /**
     * الإعدادات بتتحمّل هنا فعلًا (toArray) جوه rescue: لو فيه إعداد جديد لسه
     * migrate ما اتشغّلش له، الموقع يكمّل بالقيم الافتراضية بدل ما يقع (docs/05 #36).
     */
    private static function settings(string $class): ?object
    {
        return rescue(function () use ($class) {
            $settings = app($class);
            $settings->toArray();

            return $settings;
        }, null, true);
    }

    private static function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    private static function build(): array
    {
        /** @var GeneralSettings|null $g */ $g = self::settings(GeneralSettings::class);
        /** @var AppearanceSettings|null $a */ $a = self::settings(AppearanceSettings::class);
        /** @var ContactSettings|null $c */ $c = self::settings(ContactSettings::class);
        /** @var SeoSettings|null $s */ $s = self::settings(SeoSettings::class);
        /** @var SocialSettings|null $so */ $so = self::settings(SocialSettings::class);
        /** @var VideoSettings|null $v */ $v = self::settings(VideoSettings::class);

        $visible = fn (array $rows, string $field) => array_values(array_filter($rows,
            fn ($r) => ! empty($r['visible']) && ! empty($r[$field])));

        $whatsapp = array_map(fn ($w) => $w + [
            'link' => 'https://wa.me/' . preg_replace('/\D/', '', $w['number'])
                . (! empty($w['default_message']) ? '?text=' . rawurlencode($w['default_message']) : ''),
        ], $visible($c?->whatsapp_numbers ?? [], 'number'));

        $font = self::FONTS[$a?->font ?? 'cairo'] ?? self::FONTS['cairo'];
        $logo = self::url($g?->logo_light);

        return [
            'name' => $g?->site_name ?: config('app.name'),
            'tagline' => $g?->tagline,
            'description' => $g?->description,
            'logo' => $logo,
            'logo_dark' => self::url($g?->logo_dark) ?: $logo,
            'favicon' => self::url($g?->favicon),

            'look' => [
                'primary' => Brand::hex($a?->primary_color, Brand::DEFAULT_PRIMARY),
                'secondary' => Brand::hex($a?->secondary_color, Brand::DEFAULT_SECONDARY),
                'font_family' => $font[0],
                'font_url' => 'https://fonts.googleapis.com/css2?family=' . $font[1] . '&display=swap',
                'theme_mode' => in_array($a?->theme_mode, ['light', 'dark', 'system'], true) ? $a->theme_mode : 'system',
                'theme_toggle' => (bool) ($a?->theme_toggle ?? true),
                'top_bar' => ($a?->top_bar_enabled && $a?->top_bar_text)
                    ? ['text' => $a->top_bar_text, 'link' => $a->top_bar_link] : null,
                'footer_social' => (bool) ($a?->footer_show_social ?? true),
                'footer_hours' => (bool) ($a?->footer_show_hours ?? true),
                'footer_map' => (bool) ($a?->footer_show_map ?? false),
                'footer_payments' => (bool) ($a?->footer_show_payments ?? true),
                'footer_review' => (bool) ($a?->footer_show_review ?? true),
                'copyright' => $a?->copyright_text,
                // STEP 12b: الحجم والحواف والظلال (المظهر ← الموقع) ← متغيرات CSS في layouts.site
                'font_size' => ['sm' => 15, 'md' => 16, 'lg' => 17, 'xl' => 18][$a?->site_font_size ?? 'md'] ?? 16,
                'radius' => match ($a?->site_radius ?? 'medium') {
                    'sharp' => ['.375rem', '.5rem'],
                    'round' => ['1.25rem', '2rem'],
                    default => ['.875rem', '1.5rem'],
                },
                'shadow' => match ($a?->site_shadow ?? 'soft') {
                    'none' => ['none', 'none'],
                    'strong' => ['0 10px 24px rgb(11 16 32 / .12)', '0 24px 50px rgb(11 16 32 / .18)'],
                    default => ['0 4px 14px rgb(11 16 32 / .06)', '0 14px 34px rgb(11 16 32 / .10)'],
                },
            ],

            'contact' => [
                'phones' => $visible($c?->phones ?? [], 'number'),
                'whatsapp' => $whatsapp,
                'whatsapp_float' => (bool) ($c?->whatsapp_button_enabled ?? false) && $whatsapp !== [],
                'whatsapp_side' => ($c?->whatsapp_float_side ?? 'start') === 'end' ? 'end' : 'start',   // FIX-89
                'emails' => $visible($c?->emails ?? [], 'email'),
                'address' => $c?->address,
                // FIX-120: لو رابط الخريطة فاضي في التواصل ← ناخده من لينك الخريطة في السوشيال
                'map_url' => ($c?->map_url ?: collect($so?->visibleLinks() ?? [])->first(fn ($l) => self::socialIcon($l['platform'] ?? '', (string) ($l['url'] ?? '')) === 'map-pin')['url'] ?? null),
                'map_embed' => $c?->map_embed_url,
                // خريطة صغيرة في الفوتر: رابط التضمين لو موجود، وإلا بحث بالاسم والعنوان (تقريبي)
                'map_frame' => self::mapFrame($c?->map_embed_url, $g?->site_name ?: config('app.name'), $c?->address),
                'hours' => self::hours($c?->working_hours ?? []),
                'hours_note' => $c?->hours_note,
            ],

            'social' => array_map(fn ($l) => $l + [
                'icon' => self::socialIcon($l['platform'] ?? '', (string) ($l['url'] ?? '')),
                'name' => ($l['label'] ?? null) ?: (SocialSettings::platforms()[$l['platform'] ?? ''] ?? $l['url']),
            ], $so?->visibleLinks() ?? []),

            'videos' => [
                'title' => $v?->section_title,
                'items' => $v?->visibleItems() ?? [],
            ],

            'seo' => $s,
            // STEP 21b: الموقع والتطبيق (ملحوظة الشرح · شريط الموبايل · التقييم · المباع · PWA)
            'store' => self::settings(\Modules\System\Settings\StoreSettings::class),
            // نسخة التطوير (أو الأرشفة مقفولة من اللوحة) ← noindex
            'indexable' => app()->isProduction() && (bool) ($s?->indexing_enabled ?? false),
            'og_image' => self::url($s?->og_image) ?: $logo,
        ];
    }

    /** رابط واتساب (أول رقم ظاهر) برسالة جاهزة — لو مفيش رقم ← null */
    public static function whatsapp(?string $text = null): ?string
    {
        $wa = self::data()['contact']['whatsapp'][0] ?? null;
        if (! $wa) {
            return null;
        }

        return 'https://wa.me/' . preg_replace('/\D/', '', $wa['number']) . ($text ? '?text=' . rawurlencode($text) : '');
    }

    /** مواعيد العمل بالترتيب + النهارده + مفتوح دلوقتي؟ */
    private static function hours(array $rows): array
    {
        $now = Carbon::now();
        $today = strtolower($now->englishDayOfWeek);
        $time = $now->format('H:i');
        $openNow = false;
        $list = [];

        foreach ($rows as $row) {
            $day = $row['day'] ?? null;
            if (! isset(self::DAYS[$day])) {
                continue;
            }
            $open = ! empty($row['open']) && ! empty($row['from']) && ! empty($row['to']);
            $from = $open ? substr($row['from'], 0, 5) : null;
            $to = $open ? substr($row['to'], 0, 5) : null;

            if ($open && $day === $today) {
                $openNow = $from <= $to ? ($time >= $from && $time < $to) : ($time >= $from || $time < $to);
            }

            $list[] = [
                'day' => self::DAYS[$day],
                'today' => $day === $today,
                'open' => $open,
                'from' => $open ? self::time12($from) : null,
                'to' => $open ? self::time12($to) : null,
            ];
        }

        return ['list' => $list, 'open_now' => $list !== [] ? $openNow : null];
    }

    private static function time12(string $hm): string
    {
        $t = Carbon::createFromFormat('H:i', $hm);

        return $t->format('g:i') . ' ' . ($t->hour < 12 ? 'ص' : 'م');
    }
}
