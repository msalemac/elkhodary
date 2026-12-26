<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\Cache;
use Modules\System\Settings\AppearanceSettings;

/**
 * أيقونات الموقع: مكتبة Phosphor (1500+ أيقونة عصرية، فيها لوجوهات السوشيال).
 *
 * بنخزّن **اسم الأيقونة بس** (مثلًا: house · phone · whatsapp-logo)،
 * و"الستايل" (ملوّنة بطبقتين / مليانة / خط عادي / خط عريض) واحد للموقع كله
 * من الإعدادات ← المظهر — فتغيّر شكل كل الأيقونات من مكان واحد.
 *
 * في الـ Blade:  <x-site-icon name="house" class="h-6 w-6" />
 * في اللوحة:     IconPicker::make('icon')  (اختياري دايمًا)
 */
final class Icons
{
    public const PACKAGE_DIR = 'vendor/codeat3/blade-phosphor-icons/resources/svg';

    public const WEIGHTS = [
        'duotone' => 'ملوّنة بطبقتين (عصرية)',
        'fill' => 'مليانة',
        'regular' => 'خط عادي',
        'bold' => 'خط عريض',
        'light' => 'خط رفيع',
    ];

    private const SUFFIXES = ['bold', 'fill', 'duotone', 'light', 'thin'];

    private static ?string $weight = null;

    private static array $exists = [];

    /** كلمات بحث عربي لأشهر الأيقونات (البحث بالإنجليزي شغال على كل الأيقونات) */
    public const ARABIC = [
        'house' => 'الرئيسية بيت منزل',
        'info' => 'معلومات من نحن عن',
        'shield-check' => 'ضمان حماية أمان',
        'lock' => 'خصوصية قفل أمان',
        'file-text' => 'صفحة شروط مستند',
        'question' => 'أسئلة شائعة سؤال',
        'phone' => 'تليفون اتصال موبايل',
        'whatsapp-logo' => 'واتساب',
        'chat-circle-dots' => 'تواصل رسائل شات',
        'envelope' => 'إيميل بريد رسالة',
        'map-pin' => 'موقع خريطة عنوان فرع',
        'map-trifold' => 'خريطة',
        'clock' => 'مواعيد وقت ساعة',
        'calendar' => 'تاريخ حجز موعد',
        'truck' => 'شحن توصيل',
        'credit-card' => 'دفع فيزا',
        'money' => 'فلوس كاش سعر',
        'wallet' => 'محفظة دفع',
        'arrows-clockwise' => 'استبدال استرجاع تحديث',
        'wrench' => 'صيانة خدمات مفتاح',
        'gear' => 'إعدادات ضبط',
        'gear-six' => 'ضبط زوايا ترصيص',
        'steering-wheel' => 'دركسيون عربية زوايا',
        'car' => 'عربية سيارة',
        'car-profile' => 'عربية سيارة',
        'tire' => 'كاوتش إطار',
        'circle-dashed' => 'جنط',
        'speedometer' => 'عداد سرعة',
        'gas-pump' => 'بنزين',
        'engine' => 'موتور',
        'tag' => 'عروض سعر تخفيض',
        'percent' => 'خصم عروض',
        'seal-percent' => 'خصم عرض',
        'gift' => 'هدية',
        'sparkle' => 'جديد مميز',
        'star' => 'تقييم مميز نجمة',
        'heart' => 'مفضلة',
        'thumbs-up' => 'إعجاب',
        'users-three' => 'فريق عملاء',
        'user' => 'مستخدم حساب',
        'storefront' => 'محل معرض',
        'shopping-cart' => 'سلة شراء',
        'package' => 'منتج طرد',
        'image' => 'صورة',
        'images' => 'معرض صور',
        'play-circle' => 'فيديو تشغيل',
        'video-camera' => 'فيديو كاميرا',
        'newspaper' => 'مقالات أخبار',
        'briefcase' => 'وظائف شغل',
        'handshake' => 'شركاء اتفاق',
        'certificate' => 'شهادة اعتماد',
        'medal' => 'جودة',
        'lightning' => 'سريع',
        'link' => 'رابط',
        'globe' => 'موقع ويب',
        'magnifying-glass' => 'بحث',
        'list' => 'قائمة',
        'moon' => 'ليلي غامق',
        'sun' => 'فاتح نهاري',
        'facebook-logo' => 'فيسبوك',
        'instagram-logo' => 'انستجرام',
        'tiktok-logo' => 'تيك توك',
        'youtube-logo' => 'يوتيوب',
        'x-logo' => 'تويتر اكس',
        'snapchat-logo' => 'سناب',
        'telegram-logo' => 'تيليجرام',
        'threads-logo' => 'ثريدز',
        'linkedin-logo' => 'لينكدإن',
    ];

    /** أيقونات بتظهر أول ما تفتح الاختيار — F-85: أيقوناتي الأول */
    public static function popular(): array
    {
        return array_merge(self::customValues(), array_values(array_filter(array_keys(self::ARABIC), fn ($n) => self::exists($n))));
    }

    // ───────────────────────────── F-85: أيقوناتي (مرفوعة)

    public static function isCustom(?string $name): bool
    {
        return str_starts_with((string) $name, \Modules\System\Models\CustomIcon::PREFIX);
    }

    /** رابط صورة الأيقونة المرفوعة — null لو مش موجودة */
    public static function customUrl(?string $name): ?string
    {
        return self::isCustom($name) ? (\Modules\System\Models\CustomIcon::map()[substr((string) $name, strlen(\Modules\System\Models\CustomIcon::PREFIX))]['url'] ?? null) : null;
    }

    /** @return string[] custom:{key} */
    public static function customValues(?string $q = null): array
    {
        $out = [];
        foreach (\Modules\System\Models\CustomIcon::map() as $key => $i) {
            if ($q === null || $q === '' || str_contains(mb_strtolower($i['name']), $q) || str_contains($key, str_replace(' ', '-', $q))) {
                $out[] = \Modules\System\Models\CustomIcon::PREFIX . $key;
            }
        }

        return $out;
    }

    /** الستايل المختار للموقع */
    public static function weight(): string
    {
        return self::$weight ??= (function () {
            $w = rescue(fn () => app(AppearanceSettings::class)->icon_style, 'duotone', false);

            return array_key_exists((string) $w, self::WEIGHTS) ? $w : 'duotone';
        })();
    }

    /**
     * اسم مكوّن blade-icons للأيقونة: house ← phosphor-house-duotone
     * القيم القديمة (heroicon-… / si-…) بتتعرض زي ما هي.
     */
    public static function component(?string $name, ?string $weight = null): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        if (str_starts_with($name, 'heroicon-') || str_starts_with($name, 'si-') || str_starts_with($name, 'phosphor-')) {
            return $name;
        }

        $weight ??= self::weight();
        $file = $weight === 'regular' ? $name : "{$name}-{$weight}";

        if (self::exists($file)) {
            return 'phosphor-' . $file;
        }

        return self::exists($name) ? 'phosphor-' . $name : null;
    }

    public static function exists(string $file): bool
    {
        return self::$exists[$file] ??= is_file(base_path(self::PACKAGE_DIR . '/' . $file . '.svg'));
    }

    /** كل أسماء الأيقونات (من غير الأوزان) — في الكاش */
    public static function all(): array
    {
        return Cache::rememberForever('system:icons:phosphor', function () {
            $dir = base_path(self::PACKAGE_DIR);
            if (! is_dir($dir)) {
                return [];
            }
            $names = [];
            foreach (scandir($dir) as $f) {
                if (! str_ends_with($f, '.svg')) {
                    continue;
                }
                $n = substr($f, 0, -4);
                $suffix = substr(strrchr($n, '-') ?: '', 1);
                if (! in_array($suffix, self::SUFFIXES, true)) {
                    $names[] = $n;
                }
            }
            sort($names);

            return $names;
        });
    }

    /** البحث بالعربي (الكلمات المعروفة) أو بالإنجليزي (اسم الأيقونة) */
    public static function search(string $query, int $limit = 60): array
    {
        $q = mb_strtolower(trim($query));
        if ($q === '') {
            return self::popular();
        }

        $hits = array_fill_keys(self::customValues($q), true);   // F-85
        foreach (self::ARABIC as $name => $words) {
            if (str_contains($words, $q) && self::exists($name)) {
                $hits[$name] = true;
            }
        }
        foreach (self::all() as $name) {
            if (count($hits) >= $limit) {
                break;
            }
            if (str_contains($name, str_replace(' ', '-', $q))) {
                $hits[$name] = true;
            }
        }

        return array_slice(array_keys($hits), 0, $limit);
    }

    /** الشكل في قايمة الاختيار: الأيقونة + الاسم العربي + الاسم الإنجليزي */
    public static function optionHtml(string $name): string
    {
        if (self::isCustom($name)) {   // F-85: صورة الأيقونة + اسمها + "أيقوناتي"
            $url = self::customUrl($name);
            $label = \Modules\System\Models\CustomIcon::map()[substr($name, strlen(\Modules\System\Models\CustomIcon::PREFIX))]['name'] ?? $name;

            return '<span style="display:inline-flex;align-items:center;gap:.6rem">'
                . ($url ? '<img src="' . e($url) . '" alt="" style="width:1.5rem;height:1.5rem;object-fit:contain;flex-shrink:0">' : '')
                . '<span>' . e($label) . ' <span style="opacity:.55;font-size:.8em">⭐ أيقوناتي</span></span></span>';
        }
        $component = self::component($name);
        $svg = $component
            ? rescue(fn () => svg($component, '', ['style' => 'width:1.5rem;height:1.5rem;flex-shrink:0'])->toHtml(), '', false)
            : '';
        $ar = self::ARABIC[$name] ?? null;
        $label = $ar ? e(explode(' ', $ar)[0]) . ' <span style="opacity:.55;font-size:.8em">' . e($name) . '</span>' : e($name);

        return '<span style="display:inline-flex;align-items:center;gap:.6rem">' . $svg . '<span>' . $label . '</span></span>';
    }

    public static function options(array $names): array
    {
        $out = [];
        foreach ($names as $name) {
            $out[$name] = self::optionHtml($name);
        }

        return $out;
    }

    public static function isValid(?string $name): bool
    {
        return $name === null || $name === '' || self::exists($name) || self::customUrl($name) !== null
            || str_starts_with($name, 'heroicon-') || str_starts_with($name, 'si-');
    }
}
