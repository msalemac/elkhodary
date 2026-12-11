<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('media.max_images', 10);
        $this->migrator->add('media.max_image_mb', 5);
        $this->migrator->add('media.max_video_mb', 10);
        $this->migrator->add('media.watermark_enabled', false);
        $this->migrator->add('media.watermark_image', null);
        $this->migrator->add('media.watermark_position', 'bottom_right');
        $this->migrator->add('media.watermark_size', 25);       // % من عرض الصورة
        $this->migrator->add('media.watermark_opacity', 60);    // %
    }
};
