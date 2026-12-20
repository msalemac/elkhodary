<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\Http;
use Modules\System\Settings\VideoSettings;

/**
 * V-3: آخر فيديوهات إنستجرام وتيك توك أوتوماتيك — بالـ APIs الرسمية (مفيش طريقة رسمية من غير مفاتيح).
 *   إنستجرام: Instagram API with Instagram Login — توكن طويل (60 يوم) لحساب Business/Creator، وبيتجدد لوحده هنا.
 *   تيك توك:  Display API (scope video.list) — client key/secret + refresh token (سنة)، والـ access token (24 ساعة) بيتجدد لوحده.
 * كل sync بيرجع ['ok', 'msg'] وبيحفظ آخر خطأ عشان يبان في اللوحة.
 */
final class SocialFeeds
{
    /** الكل (الـ cron كل 6 ساعات): يوتيوب + إنستجرام + تيك توك */
    public static function syncAll(): array
    {
        return ['youtube' => YouTubeFeed::sync(), 'instagram' => self::instagram(), 'tiktok' => self::tiktok()];
    }

    public static function instagram(): array
    {
        $s = app(VideoSettings::class);
        if (! $s->instagram_auto) {
            return ['ok' => false, 'msg' => 'إنستجرام أوتوماتيك مقفول'];
        }
        if (blank($s->instagram_token)) {
            return self::fail($s, 'instagram', 'محتاج توكن إنستجرام (Instagram API with Instagram Login)');
        }
        try {
            // التوكن الطويل بيخلص بعد 60 يوم — بنجدده كل ~45 يوم (لازم يكون عدّى عليه 24 ساعة)
            $refreshed = $s->instagram_token_refreshed_at ? \Carbon\Carbon::parse($s->instagram_token_refreshed_at) : null;
            if (! $refreshed || $refreshed->lt(now()->subDays(45))) {
                $r = Http::timeout(10)->get('https://graph.instagram.com/refresh_access_token', ['grant_type' => 'ig_refresh_token', 'access_token' => $s->instagram_token]);
                if ($r->ok() && filled($r->json('access_token'))) {
                    $s->instagram_token = $r->json('access_token');
                    $s->instagram_token_refreshed_at = now()->toDateTimeString();
                }
            }
            $r = Http::timeout(12)->get('https://graph.instagram.com/me/media', [
                'fields' => 'id,caption,media_type,media_url,permalink,thumbnail_url,timestamp', 'limit' => 30, 'access_token' => $s->instagram_token,
            ]);
            if (! $r->ok()) {
                return self::fail($s, 'instagram', 'إنستجرام رجّع ' . $r->status() . ': ' . mb_substr((string) $r->json('error.message'), 0, 160));
            }
            $list = collect((array) $r->json('data'))->filter(fn ($m) => ($m['media_type'] ?? '') === 'VIDEO' && ! empty($m['permalink']))
                ->take(15)->map(fn ($m) => ['title' => self::title($m['caption'] ?? '', 'فيديو إنستجرام'), 'url' => $m['permalink'],
                    'thumb' => $m['thumbnail_url'] ?? null, 'published' => substr((string) ($m['timestamp'] ?? ''), 0, 10) ?: null])->values()->all();
        } catch (\Throwable $e) {
            return self::fail($s, 'instagram', $e->getMessage());
        }

        return self::done($s, 'instagram', $list);
    }

    public static function tiktok(): array
    {
        $s = app(VideoSettings::class);
        if (! $s->tiktok_auto) {
            return ['ok' => false, 'msg' => 'تيك توك أوتوماتيك مقفول'];
        }
        if (blank($s->tiktok_client_key) || blank($s->tiktok_client_secret) || blank($s->tiktok_refresh_token)) {
            return self::fail($s, 'tiktok', 'محتاج Client key وClient secret وRefresh token من TikTok for Developers');
        }
        try {
            $exp = $s->tiktok_access_expires_at ? \Carbon\Carbon::parse($s->tiktok_access_expires_at) : null;
            if (blank($s->tiktok_access_token) || ! $exp || $exp->lt(now()->addMinutes(10))) {
                $r = Http::asForm()->timeout(10)->post('https://open.tiktokapis.com/v2/oauth/token/', [
                    'client_key' => $s->tiktok_client_key, 'client_secret' => $s->tiktok_client_secret,
                    'grant_type' => 'refresh_token', 'refresh_token' => $s->tiktok_refresh_token,
                ]);
                if (! $r->ok() || blank($r->json('access_token'))) {
                    return self::fail($s, 'tiktok', 'تجديد التوكن فشل: ' . mb_substr((string) ($r->json('error_description') ?: $r->json('error') ?: $r->status()), 0, 160));
                }
                $s->tiktok_access_token = $r->json('access_token');
                $s->tiktok_access_expires_at = now()->addSeconds((int) $r->json('expires_in', 86400))->toDateTimeString();
                if (filled($r->json('refresh_token'))) {
                    $s->tiktok_refresh_token = $r->json('refresh_token');
                }
            }
            $r = Http::withToken($s->tiktok_access_token)->timeout(12)
                ->post('https://open.tiktokapis.com/v2/video/list/?fields=id,title,video_description,cover_image_url,share_url,create_time', ['max_count' => 20]);
            if (! $r->ok() || ($r->json('error.code') && $r->json('error.code') !== 'ok')) {
                return self::fail($s, 'tiktok', 'تيك توك رجّع ' . $r->status() . ': ' . mb_substr((string) $r->json('error.message'), 0, 160));
            }
            $list = collect((array) $r->json('data.videos'))->filter(fn ($v) => ! empty($v['share_url']))->take(15)
                ->map(fn ($v) => ['title' => self::title(($v['title'] ?? '') ?: ($v['video_description'] ?? ''), 'فيديو تيك توك'), 'url' => $v['share_url'],
                    'thumb' => $v['cover_image_url'] ?? null, 'published' => isset($v['create_time']) ? date('Y-m-d', (int) $v['create_time']) : null])->values()->all();
        } catch (\Throwable $e) {
            return self::fail($s, 'tiktok', $e->getMessage());
        }

        return self::done($s, 'tiktok', $list);
    }

    private static function title(string $text, string $fallback): string
    {
        $t = trim((string) preg_replace('/\s+/u', ' ', preg_replace('/#\S+/u', '', $text)));

        return $t !== '' ? mb_substr($t, 0, 120) : $fallback;
    }

    private static function done(VideoSettings $s, string $p, array $list): array
    {
        if ($list) {
            $s->{$p . '_latest'} = $list;
        }
        $s->{$p . '_synced_at'} = now()->format('Y-m-d H:i');
        $s->{$p . '_error'} = null;
        $s->save();
        rescue(fn () => cache()->forget('site.data'), report: false);

        return ['ok' => true, 'msg' => count($list) . ' فيديو'];
    }

    private static function fail(VideoSettings $s, string $p, string $msg): array
    {
        $s->{$p . '_error'} = now()->format('Y-m-d H:i') . ' — ' . $msg;
        $s->save();

        return ['ok' => false, 'msg' => $msg];
    }
}
