<?php

namespace Modules\Catalog\Support;

use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Settings\MediaSettings;
use Spatie\Image\Enums\AlignPosition;
use Spatie\Image\Enums\Unit;
use Spatie\MediaLibrary\Conversions\Conversion;

/**
 * العلامة المائية على صور الأصناف (من الإعدادات ← الصور والعلامة المائية).
 * الـ Enums بتتختار بالاسم (عشان أي اختلاف بسيط في أسماء الحالات بين إصدارات spatie/image ما يوقعش حاجة).
 */
final class Watermark
{
    public static function settings(): ?MediaSettings
    {
        return rescue(function () {
            $s = app(MediaSettings::class);
            $s->toArray();

            return $s;
        }, null, false);
    }

    /** مسار ملف العلامة على السيرفر (أو null لو مقفولة/مش موجودة) */
    public static function path(): ?string
    {
        $s = self::settings();
        if (! $s?->watermark_enabled || ! $s->watermark_image) {
            return null;
        }
        $path = Storage::disk('public')->path($s->watermark_image);

        return is_file($path) ? $path : null;
    }

    private static function enumCase(string $enum, string $wanted): mixed
    {
        $needle = strtolower(str_replace('_', '', $wanted));
        foreach ($enum::cases() as $case) {
            if (strtolower($case->name) === $needle) {
                return $case;
            }
        }

        return null;
    }

    public static function apply(Conversion $conversion): Conversion
    {
        $path = self::path();
        if (! $path) {
            return $conversion;
        }
        $s = self::settings();

        $args = ['alpha' => max(5, min(100, $s->watermark_opacity))];
        $position = self::enumCase(AlignPosition::class, $s->watermark_position);
        if ($position) {
            $args['position'] = $position;
        }
        $percent = self::enumCase(Unit::class, 'percent');
        if ($percent) {
            $args += [
                'paddingX' => 3, 'paddingY' => 3, 'paddingUnit' => $percent,
                'width' => max(5, min(80, $s->watermark_size)), 'widthUnit' => $percent,
            ];
        }

        return $conversion->watermark($path, ...$args);
    }
}
