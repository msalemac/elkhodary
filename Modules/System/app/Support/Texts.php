<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\Cache;
use Modules\System\Models\Text;

/**
 * قراءة النصوص المعدّلة: كلها في الكاش كـ [key => value] (المعدّل بس)،
 * ومتحفوظة في الذاكرة طول الطلب ← استعلام واحد للكاش في الطلب كله.
 */
final class Texts
{
    public const CACHE_KEY = 'system:texts';

    private static ?array $map = null;

    public static function get(string $key): ?string
    {
        if (self::$map === null) {
            try {
                self::$map = Cache::rememberForever(self::CACHE_KEY, fn () => Text::query()
                    ->whereNotNull('value')->where('value', '!=', '')
                    ->pluck('value', 'key')->all());
            } catch (\Throwable) {
                self::$map = [];                    // الجدول لسه مش موجود (أول تركيب)
            }
        }

        return self::$map[$key] ?? null;
    }

    public static function flush(): void
    {
        self::$map = null;
        Cache::forget(self::CACHE_KEY);
    }

    /** أسماء المجموعات بالعربي (أي مجموعة جديدة تتضاف هنا) */
    public static function groups(): array
    {
        return [
            'general' => 'عام',
            'site' => 'الموقع',
            'header' => 'الهيدر',
            'footer' => 'الفوتر',
            'home' => 'الرئيسية',
            'catalog' => 'الكتالوج',
            'product' => 'صفحة المنتج',
            'contact' => 'التواصل',
            'mail' => 'الإيميلات',
            'panel' => 'اللوحة',
        ];
    }
}
