<?php

namespace Modules\System\Settings;

use Spatie\LaravelSettings\Settings;

/** FIX-123: رفع النسخ الاحتياطية لـ Google Drive (برّه السيرفر) */
class BackupSettings extends Settings
{
    public bool $drive_enabled = false;

    public ?string $google_client_id = null;

    public ?string $google_client_secret = null;

    public ?string $google_refresh_token = null;

    public ?string $google_account = null;

    public string $drive_folder_name = 'elkhodary-backups';

    public ?string $drive_folder_id = null;

    public int $drive_keep = 14;

    public bool $drive_files = true;

    public ?string $last_at = null;

    public ?string $last_status = null;

    /** FIX-124: مفتاح رابط المراقبة (UptimeRobot) */
    public ?string $health_key = null;

    public static function group(): string
    {
        return 'backup';
    }

    public static function encrypted(): array
    {
        return ['google_client_secret', 'google_refresh_token'];
    }
}
