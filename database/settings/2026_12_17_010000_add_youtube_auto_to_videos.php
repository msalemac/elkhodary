<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** H-1: يوتيوب أوتوماتيك (RSS القناة) */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('videos.youtube_channel', null);
        $this->migrator->add('videos.youtube_auto', false);
        $this->migrator->add('videos.youtube_limit', 6);
        $this->migrator->add('videos.youtube_latest', []);
        $this->migrator->add('videos.youtube_synced_at', null);
    }
};
