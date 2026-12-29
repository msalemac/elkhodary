<?php

namespace Modules\System\Console;

use Illuminate\Console\Command;
use Modules\System\Settings\BackupSettings;
use Modules\System\Support\DriveBackup;

/** FIX-123: ارفع آخر نسخة احتياطية لـ Google Drive (بيشتغل لوحده 4:00 الصبح بعد نسخة 3:15) */
class BackupDriveCommand extends Command
{
    protected $signature = 'backup:drive {--force : حتى لو مقفول من اللوحة}';

    protected $description = 'ارفع آخر نسخة احتياطية لـ Google Drive';

    public function handle(): int
    {
        if (! $this->option('force') && ! app(BackupSettings::class)->drive_enabled) {
            $this->line('Google Drive مقفول من اللوحة');

            return self::SUCCESS;
        }
        $msg = DriveBackup::run();
        $this->line($msg);

        return str_starts_with($msg, '✔') ? self::SUCCESS : self::FAILURE;
    }
}
