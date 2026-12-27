<?php

namespace Modules\Catalog\Settings;

use Spatie\LaravelSettings\Settings;

/** الصور والفيديو: الحدود والعلامة المائية */
class MediaSettings extends Settings
{
    public int $max_images;

    public int $max_image_mb;

    public int $max_video_mb;

    public bool $watermark_enabled;

    public ?string $watermark_image;

    public string $watermark_position;

    public int $watermark_size;

    public int $watermark_opacity;

    public bool $slim_uploads = true;   // FIX-91

    public static function positions(): array
    {
        return [
            'bottom_right' => 'تحت — يمين', 'bottom_left' => 'تحت — شمال', 'bottom' => 'تحت — في النص',
            'center' => 'في النص', 'top_right' => 'فوق — يمين', 'top_left' => 'فوق — شمال',
        ];
    }

    public static function group(): string
    {
        return 'media';
    }
}
