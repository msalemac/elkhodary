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

    // ── H-1: يوتيوب أوتوماتيك (RSS القناة — من غير API key) كل 6 ساعات
    public ?string $youtube_channel = null;

    public bool $youtube_auto = false;

    public int $youtube_limit = 6;

    /** آخر فيديوهات القناة: [['title','url','published'], …] */
    public array $youtube_latest = [];

    public ?string $youtube_synced_at = null;

    /** شكل كل منصة (البوكس بتاعها في الرئيسية) */
    public const PLATFORM_LOOK = [
        'youtube' => ['icon' => 'youtube-logo', 'color' => '#FF0000'],
        'tiktok' => ['icon' => 'tiktok-logo', 'color' => '#111111'],
        'facebook' => ['icon' => 'facebook-logo', 'color' => '#1877F2'],
        'instagram' => ['icon' => 'instagram-logo', 'color' => '#E1306C'],
        'file' => ['icon' => 'film-strip', 'color' => '#DC2626'],
    ];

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

        $manual = array_values(array_filter($this->items, fn ($v) => ! empty($v['visible'])
            && (($v['source'] ?? null) === 'file' ? ! empty($v['file']) : ! empty($v['url']))));
        if (! $this->youtube_auto || ! $this->youtube_latest) {
            return $manual;
        }
        // H-1: آخر فيديوهات القناة الأول (من غير تكرار مع اللي متضاف بإيدك)
        $have = array_filter(array_map(fn ($v) => ($v['source'] ?? '') === 'youtube' ? self::youtubeId($v['url'] ?? null) : null, $manual));
        $auto = [];
        foreach (array_slice($this->youtube_latest, 0, max(1, min(15, $this->youtube_limit ?: 6))) as $v) {
            $id = self::youtubeId($v['url'] ?? null);
            if ($id && ! in_array($id, $have, true)) {
                $auto[] = ['title' => (string) ($v['title'] ?? ''), 'source' => 'youtube', 'url' => $v['url'], 'visible' => true, 'auto' => true];
            }
        }

        return array_merge($auto, $manual);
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
