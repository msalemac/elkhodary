<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** FIX-123: Google Drive للنسخ الاحتياطية — مقفول لحد ما تربط الحساب من اللوحة */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('backup.drive_enabled', false);
        $this->migrator->add('backup.google_client_id', null);
        $this->migrator->addEncrypted('backup.google_client_secret', null);
        $this->migrator->addEncrypted('backup.google_refresh_token', null);
        $this->migrator->add('backup.google_account', null);
        $this->migrator->add('backup.drive_folder_name', 'elkhodary-backups');
        $this->migrator->add('backup.drive_folder_id', null);
        $this->migrator->add('backup.drive_keep', 14);
        $this->migrator->add('backup.drive_files', true);
        $this->migrator->add('backup.last_at', null);
        $this->migrator->add('backup.last_status', null);
    }
};
