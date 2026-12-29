<?php

namespace Modules\System\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\System\Filament\Pages\ManageBackup;
use Modules\System\Settings\BackupSettings;
use Modules\System\Support\DriveBackup;

/** FIX-123: ربط Google Drive مرة واحدة (OAuth) ← بيحفظ الـ refresh token متشفّر. Redirect URI: {APP_URL}/_system/google-drive/callback */
class GoogleDriveConnectController
{
    private static function allowed(): bool
    {
        $u = auth()->user();

        return $u instanceof User && ($u->isDeveloper() || $u->can('View:ManageBackup'));
    }

    public function start(Request $r)
    {
        abort_unless(self::allowed(), 403);
        $s = app(BackupSettings::class);
        if (blank($s->google_client_id) || blank($s->google_client_secret)) {
            return redirect()->to(ManageBackup::getUrl())->with('gd', 'اكتب Client ID وClient secret واحفظ الأول');
        }
        $state = Str::random(40);
        $r->session()->put('gdrive_state', $state);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => $s->google_client_id, 'redirect_uri' => DriveBackup::redirectUri(), 'response_type' => 'code',
            'scope' => DriveBackup::SCOPE . ' email', 'access_type' => 'offline', 'prompt' => 'consent', 'state' => $state,
        ]));
    }

    public function callback(Request $r)
    {
        abort_unless(self::allowed(), 403);
        $state = $r->session()->pull('gdrive_state');
        abort_unless($state && hash_equals($state, (string) $r->query('state')), 419);
        $back = fn (string $msg) => redirect()->to(ManageBackup::getUrl())->with('gd', $msg);
        if ($r->filled('error') || ! $r->filled('code')) {
            return $back('جوجل ما وافقش: ' . e((string) ($r->query('error') ?: 'مفيش كود')));
        }
        $s = app(BackupSettings::class);
        $res = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'client_id' => $s->google_client_id, 'client_secret' => $s->google_client_secret, 'code' => (string) $r->query('code'),
            'grant_type' => 'authorization_code', 'redirect_uri' => DriveBackup::redirectUri(),
        ]);
        if (! $res->ok() || blank($res->json('refresh_token'))) {
            return $back('الربط فشل: ' . e((string) ($res->json('error_description') ?: $res->json('error') ?: $res->status())));
        }
        $who = Http::withToken((string) $res->json('access_token'))->timeout(10)->get('https://www.googleapis.com/oauth2/v3/userinfo');
        $s->google_refresh_token = (string) $res->json('refresh_token');
        $s->google_account = $who->ok() ? $who->json('email') : null;
        $s->drive_enabled = true;
        $s->save();

        return $back('✔ Google Drive اترابط — دوس "ارفع آخر نسخة دلوقتي" عشان تجرّب');
    }
}
