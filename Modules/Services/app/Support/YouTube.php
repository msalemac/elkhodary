<?php

namespace Modules\Services\Support;

use Illuminate\Support\Facades\Http;

/** ▶ يوتيوب (S-5): ID من أي رابط + عنوان الفيديو من oEmbed (من غير API key) */
final class YouTube
{
    public static function id(string $url): ?string
    {
        if (class_exists(\Modules\System\Settings\VideoSettings::class)) {
            return \Modules\System\Settings\VideoSettings::youtubeId($url);
        }

        return preg_match('~(?:youtu\.be/|v=|/shorts/|/embed/|/live/)([A-Za-z0-9_-]{11})~', $url, $m) ? $m[1] : null;
    }

    /** عنوان الفيديو — null لو الرابط غلط أو يوتيوب مش بيرد (5 ثواني) */
    public static function title(string $url): ?string
    {
        $id = self::id($url);
        if (! $id) {
            return null;
        }

        return cache()->remember('yt.title.' . $id, 86400, fn () => rescue(function () use ($id) {
            $r = Http::timeout(5)->acceptJson()->get('https://www.youtube.com/oembed', ['url' => 'https://www.youtube.com/watch?v=' . $id, 'format' => 'json']);

            return $r->ok() ? (string) $r->json('title') ?: null : null;
        }, null, false));
    }
}
