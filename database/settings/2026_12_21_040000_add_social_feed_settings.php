<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** V-3: إنستجرام وتيك توك أوتوماتيك (APIs رسمية بمفاتيح الحساب) — مقفولين افتراضيًا */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['instagram', 'tiktok'] as $p) {
            $this->migrator->add("videos.{$p}_auto", false);
            $this->migrator->add("videos.{$p}_limit", 6);
            $this->migrator->add("videos.{$p}_latest", []);
            $this->migrator->add("videos.{$p}_synced_at", null);
            $this->migrator->add("videos.{$p}_error", null);
        }
        $this->migrator->addEncrypted('videos.instagram_token', null);
        $this->migrator->add('videos.instagram_token_refreshed_at', null);
        $this->migrator->add('videos.tiktok_client_key', null);
        $this->migrator->addEncrypted('videos.tiktok_client_secret', null);
        $this->migrator->addEncrypted('videos.tiktok_refresh_token', null);
        $this->migrator->addEncrypted('videos.tiktok_access_token', null);
        $this->migrator->add('videos.tiktok_access_expires_at', null);
    }
};
