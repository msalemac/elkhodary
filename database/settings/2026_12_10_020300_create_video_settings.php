<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('videos.section_enabled', false);
        $this->migrator->add('videos.section_title', null);
        $this->migrator->add('videos.items', []);
    }
};
