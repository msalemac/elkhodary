<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * فيديوهات المركز (قسم في الموقع): قائمة مفتوحة بترتيب.
 * كل عنصر: title · source (من sources()) · url · file (MP4 ≤ 10MB) · visible
 */
class VideoSettings extends Settings
{
    public bool $section_enabled;

    public ?string $section_title;

    public array $items;

    public static function sources(): array
    {
        return [
            'youtube' => 'يوتيوب',
            'tiktok' => 'تيك توك',
            'facebook' => 'فيسبوك',
            'instagram' => 'إنستجرام',
            'file' => 'ملف MP4 مرفوع',
        ];
    }

    /** الفيديوهات اللي تظهر بس، بالترتيب */
    public function visibleItems(): array
    {
        if (! $this->section_enabled) {
            return [];
        }

        return array_values(array_filter($this->items, fn ($v) => ! empty($v['visible'])
            && (($v['source'] ?? null) === 'file' ? ! empty($v['file']) : ! empty($v['url']))));
    }

    /** رقم فيديو يوتيوب من أي شكل رابط (watch / youtu.be / shorts / embed) */
    public static function youtubeId(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/))([A-Za-z0-9_-]{11})~', $url, $m);

        return $m[1] ?? null;
    }

    public static function group(): string
    {
        return 'videos';
    }
}
