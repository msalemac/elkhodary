<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * السوشيال ميديا: قائمة مفتوحة — أي منصة، أي عدد، بترتيب.
 * كل عنصر: platform · label · url · visible
 */
class SocialSettings extends Settings
{
    public array $links;

    /** المنصات المتاحة (المفتاح بيستخدم لاختيار الأيقونة في الموقع) */
    public static function platforms(): array
    {
        return [
            'facebook' => 'فيسبوك',
            'instagram' => 'إنستجرام',
            'tiktok' => 'تيك توك',
            'youtube' => 'يوتيوب',
            'x' => 'إكس (تويتر)',
            'snapchat' => 'سناب شات',
            'telegram' => 'تيليجرام',
            'whatsapp_channel' => 'قناة واتساب',
            'threads' => 'ثريدز',
            'linkedin' => 'لينكدإن',
            'other' => 'أخرى',
        ];
    }

    /** اللينكات اللي تظهر في الموقع بس، بالترتيب */
    public function visibleLinks(): array
    {
        return array_values(array_filter($this->links, fn ($l) => ! empty($l['visible']) && ! empty($l['url'])));
    }

    public static function group(): string
    {
        return 'social';
    }
}
