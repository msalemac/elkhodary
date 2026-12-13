<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\Http;
use Modules\System\Settings\VideoSettings;

/**
 * ▶ يوتيوب أوتوماتيك (H-1): آخر فيديوهات القناة من RSS (youtube.com/feeds/videos.xml) — من غير API key
 * القناة: ID (UC…) أو رابط /channel/UC… أو @handle أو رابط القناة ← بنجيب الـ ID من صفحة القناة مرة واحدة
 */
final class YouTubeFeed
{
    /** ID القناة (UC + 22 حرف) أو null */
    public static function channelId(?string $input): ?string
    {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }
        if (preg_match('~(UC[A-Za-z0-9_-]{22})~', $input, $m)) {
            return $m[1];
        }
        $url = str_starts_with($input, 'http') ? $input : 'https://www.youtube.com/' . (str_starts_with($input, '@') ? $input : '@' . $input);
        if (! preg_match('~^https://(www\.|m\.)?youtube\.com/~', $url)) {
            return null;
        }

        return cache()->remember('yt.cid.' . md5($url), 86400 * 30, function () use ($url) {
            $html = (string) rescue(fn () => Http::timeout(8)->withHeaders(['Accept-Language' => 'en'])->get($url)->body(), '', false);
            foreach (['~"externalId":"(UC[A-Za-z0-9_-]{22})"~', '~<link rel="canonical" href="https://www\.youtube\.com/channel/(UC[A-Za-z0-9_-]{22})"~', '~"channelId":"(UC[A-Za-z0-9_-]{22})"~'] as $re) {
                if (preg_match($re, $html, $m)) {
                    return $m[1];
                }
            }

            return null;
        }) ?: null;
    }

    /** @return list<array{title:string,url:string,published:?string}> */
    public static function fetch(string $channelId, int $limit = 15): array
    {
        $r = Http::timeout(10)->get('https://www.youtube.com/feeds/videos.xml', ['channel_id' => $channelId]);
        if (! $r->ok()) {
            throw new \RuntimeException('يوتيوب رجّع ' . $r->status());
        }
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($r->body(), 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_use_internal_errors($prev);
        if (! $xml) {
            throw new \RuntimeException('الـ RSS مش مفهوم');
        }
        $out = [];
        foreach ($xml->entry as $e) {
            $yt = $e->children('http://www.youtube.com/xml/schemas/2015');
            $id = (string) ($yt->videoId ?? '');
            if (! preg_match('~^[A-Za-z0-9_-]{11}$~', $id)) {
                continue;
            }
            $out[] = ['title' => mb_substr(trim((string) $e->title), 0, 150), 'url' => 'https://www.youtube.com/watch?v=' . $id,
                'published' => substr((string) $e->published, 0, 10) ?: null];
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /** اسحب وخزّن في الإعدادات ← عدد الفيديوهات (أو رسالة خطأ) */
    public static function sync(): array
    {
        $s = app(VideoSettings::class);
        if (! $s->youtube_auto) {
            return ['ok' => false, 'msg' => 'يوتيوب أوتوماتيك مقفول'];
        }
        $id = self::channelId($s->youtube_channel);
        if (! $id) {
            return ['ok' => false, 'msg' => 'مش عارف أوصل لـ ID القناة — حط رابط القناة أو @الاسم أو UC…'];
        }
        try {
            $list = self::fetch($id);
        } catch (\Throwable $e) {
            return ['ok' => false, 'msg' => $e->getMessage()];
        }
        if ($list) {
            $s->youtube_latest = $list;
        }
        $s->youtube_synced_at = now()->format('Y-m-d H:i');
        $s->save();
        rescue(fn () => cache()->forget('site.data'), report: false);

        return ['ok' => true, 'n' => count($list), 'msg' => count($list) . ' فيديو'];
    }
}
