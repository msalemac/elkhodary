<?php

namespace Modules\System\Support;

use Illuminate\Support\Facades\Http;
use Modules\System\Settings\BackupSettings;
use RuntimeException;

/**
 * FIX-123: بيرفع آخر نسخة من ~/backups/<app> لفولدر في Google Drive (OAuth · صلاحية drive.file بس =
 * بيشوف الملفات اللي هو رفعها وبس) ويمسح الأقدم من "كام نسخة تفضل". من غير مكتبات إضافية (Http بتاع Laravel).
 */
class DriveBackup
{
    public const SCOPE = 'https://www.googleapis.com/auth/drive.file';

    private const CHUNK = 8 * 1024 * 1024;   // مضاعف 256KB زي ما جوجل طالب

    public static function dir(): string
    {
        return dirname(base_path()) . '/backups/' . basename(base_path());
    }

    public static function redirectUri(): string
    {
        return rtrim((string) config('app.url'), '/') . '/_system/google-drive/callback';
    }

    /** آخر نسخة قاعدة + آخر نسخة ملفات (لو مفعّلة) */
    public static function latestLocal(bool $files): array
    {
        $pick = function (string $glob): ?string {
            $all = glob(self::dir() . '/' . $glob) ?: [];
            usort($all, fn ($a, $b) => filemtime($b) <=> filemtime($a));

            return $all[0] ?? null;
        };

        return array_values(array_filter([$pick('db-*.sql.gz'), $files ? $pick('files-*.tar.gz') : null]));
    }

    public static function token(BackupSettings $s): string
    {
        if (blank($s->google_client_id) || blank($s->google_client_secret) || blank($s->google_refresh_token)) {
            throw new RuntimeException('الحساب مش مربوط — اكتب Client ID وSecret ودوس "اربط Google Drive"');
        }
        $r = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
            'client_id' => $s->google_client_id, 'client_secret' => $s->google_client_secret,
            'refresh_token' => $s->google_refresh_token, 'grant_type' => 'refresh_token',
        ]);
        if (! $r->ok() || blank($r->json('access_token'))) {
            throw new RuntimeException('جوجل رفض التجديد: ' . ($r->json('error_description') ?: $r->json('error') ?: $r->status()) . ' — اربط الحساب تاني');
        }

        return (string) $r->json('access_token');
    }

    private static function folder(string $t, BackupSettings $s): string
    {
        if ($s->drive_folder_id) {
            $r = Http::withToken($t)->timeout(20)->get('https://www.googleapis.com/drive/v3/files/' . $s->drive_folder_id, ['fields' => 'id,trashed']);
            if ($r->ok() && ! $r->json('trashed')) {
                return $s->drive_folder_id;
            }
        }
        $r = Http::withToken($t)->timeout(20)->post('https://www.googleapis.com/drive/v3/files?fields=id', [
            'name' => $s->drive_folder_name ?: 'elkhodary-backups', 'mimeType' => 'application/vnd.google-apps.folder',
        ]);
        if (! $r->ok()) {
            throw new RuntimeException('مقدرتش أعمل الفولدر: ' . $r->status());
        }
        $s->drive_folder_id = (string) $r->json('id');
        $s->save();

        return $s->drive_folder_id;
    }

    /** الملفات اللي في الفولدر: [name => id] الأحدث الأول */
    private static function remote(string $t, string $folder): array
    {
        $r = Http::withToken($t)->timeout(20)->get('https://www.googleapis.com/drive/v3/files', [
            'q' => "'{$folder}' in parents and trashed = false", 'orderBy' => 'createdTime desc',
            'fields' => 'files(id,name)', 'pageSize' => 200,
        ]);

        return $r->ok() ? collect($r->json('files', []))->pluck('id', 'name')->all() : [];
    }

    private static function upload(string $t, string $folder, string $path): void
    {
        $size = filesize($path);
        $init = Http::withToken($t)->timeout(30)->withHeaders(['X-Upload-Content-Type' => 'application/gzip', 'X-Upload-Content-Length' => (string) $size])
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable', ['name' => basename($path), 'parents' => [$folder]]);
        $url = $init->header('Location');
        if (! $init->ok() || ! $url) {
            throw new RuntimeException('جوجل رفض بداية الرفع: ' . $init->status());
        }
        $fh = fopen($path, 'rb');
        try {
            for ($from = 0; $from < $size; $from += self::CHUNK) {
                $chunk = fread($fh, self::CHUNK);
                $to = $from + strlen($chunk) - 1;
                $r = Http::timeout(300)->withHeaders(['Content-Range' => "bytes {$from}-{$to}/{$size}"])
                    ->withBody($chunk, 'application/gzip')->put($url);
                if (! in_array($r->status(), [200, 201, 308], true)) {
                    throw new RuntimeException('الرفع وقف عند ' . round($from / 1048576) . 'MB: ' . $r->status());
                }
            }
        } finally {
            fclose($fh);
        }
    }

    public static function disconnect(): void
    {
        $s = app(BackupSettings::class);
        if ($s->google_refresh_token) {
            rescue(fn () => Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/revoke', ['token' => $s->google_refresh_token]), null, false);
        }
        $s->google_refresh_token = null;
        $s->google_account = null;
        $s->drive_enabled = false;
        $s->save();
    }

    /** الرفع كله: بيرجّع رسالة للّوحة ويحفظ الحالة */
    public static function run(): string
    {
        $s = app(BackupSettings::class);
        try {
            $local = self::latestLocal($s->drive_files);
            if (! $local) {
                throw new RuntimeException('مفيش نسخ في ' . self::dir() . ' — اتأكد من سطر الـ cron بتاع backup-db.sh');
            }
            $t = self::token($s);
            $folder = self::folder($t, $s);
            $have = self::remote($t, $folder);
            $sent = [];
            foreach ($local as $f) {
                if (! isset($have[basename($f)])) {
                    self::upload($t, $folder, $f);
                    $sent[] = basename($f);
                }
            }
            // الأقدم من العدد المطلوب لكل نوع (قاعدة / ملفات) يتمسح من Drive
            $keep = max(1, min(60, $s->drive_keep));
            $deleted = 0;
            foreach (['db-', 'files-'] as $prefix) {
                $mine = array_filter(self::remote($t, $folder), fn ($n) => str_starts_with($n, $prefix), ARRAY_FILTER_USE_KEY);
                foreach (array_slice($mine, $keep, null, true) as $id) {
                    Http::withToken($t)->timeout(20)->delete('https://www.googleapis.com/drive/v3/files/' . $id);
                    $deleted++;
                }
            }
            $msg = '✔ ' . ($sent ? 'اترفع: ' . implode('، ', $sent) : 'آخر نسخة موجودة على Drive أصلًا') . ($deleted ? " · اتمسح {$deleted} قديم" : '');
        } catch (\Throwable $e) {
            $msg = '✘ ' . $e->getMessage();
        }
        $s->last_at = now()->toDateTimeString();
        $s->last_status = mb_substr($msg, 0, 300);
        $s->save();

        return $msg;
    }
}
