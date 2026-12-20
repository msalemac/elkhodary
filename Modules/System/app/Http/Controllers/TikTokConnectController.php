<?php

namespace Modules\System\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\System\Filament\Pages\ManageVideos;
use Modules\System\Settings\VideoSettings;

/**
 * V-3: ربط حساب تيك توك مرة واحدة (OAuth) ← بيحفظ الـ refresh token لوحده (بدل ما يتنسخ بإيد).
 * الـ Redirect URI اللي يتكتب في تطبيق TikTok for Developers: {APP_URL}/_system/tiktok/callback
 */
class TikTokConnectController
{
    private static function allowed(): bool
    {
        $u = auth()->user();

        return $u instanceof User && ($u->isDeveloper() || $u->can('View:ManageVideos'));
    }

    public static function redirectUri(): string
    {
        return rtrim((string) config('app.url'), '/') . '/_system/tiktok/callback';
    }

    public function start(Request $r)
    {
        abort_unless(self::allowed(), 403);
        $s = app(VideoSettings::class);
        if (blank($s->tiktok_client_key)) {
            return redirect()->to(ManageVideos::getUrl())->with('tt', 'اكتب Client key وClient secret واحفظ الأول');
        }
        $state = Str::random(40);
        $r->session()->put('tiktok_state', $state);

        return redirect()->away('https://www.tiktok.com/v2/auth/authorize/?' . http_build_query([
            'client_key' => $s->tiktok_client_key, 'scope' => 'user.info.basic,video.list', 'response_type' => 'code',
            'redirect_uri' => self::redirectUri(), 'state' => $state,
        ]));
    }

    public function callback(Request $r)
    {
        abort_unless(self::allowed(), 403);
        $state = $r->session()->pull('tiktok_state');
        abort_unless($state && hash_equals($state, (string) $r->query('state')), 419);
        $back = fn (string $msg) => redirect()->to(ManageVideos::getUrl())->with('tt', $msg);
        if ($r->filled('error') || ! $r->filled('code')) {
            return $back('تيك توك ما وافقش: ' . e((string) ($r->query('error_description') ?: $r->query('error') ?: 'مفيش كود')));
        }
        $s = app(VideoSettings::class);
        $res = Http::asForm()->timeout(10)->post('https://open.tiktokapis.com/v2/oauth/token/', [
            'client_key' => $s->tiktok_client_key, 'client_secret' => $s->tiktok_client_secret, 'code' => (string) $r->query('code'),
            'grant_type' => 'authorization_code', 'redirect_uri' => self::redirectUri(),
        ]);
        if (! $res->ok() || blank($res->json('refresh_token'))) {
            return $back('الربط فشل: ' . e((string) ($res->json('error_description') ?: $res->json('error') ?: $res->status())));
        }
        $s->tiktok_access_token = $res->json('access_token');
        $s->tiktok_refresh_token = $res->json('refresh_token');
        $s->tiktok_access_expires_at = now()->addSeconds((int) $res->json('expires_in', 86400))->toDateTimeString();
        $s->tiktok_error = null;
        $s->save();

        return $back('✔ حساب تيك توك اترابط — دوس "اسحب دلوقتي"');
    }
}
