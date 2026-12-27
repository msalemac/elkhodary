<?php

namespace Modules\System\Support;

use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * FIX-91: تصغير صور الواجهة وقت الرفع (لوجو · أقسام · خدمات · فريق · إعلانات · ماركات · عروض).
 * - بيصغّر لحد أكبر مقاس التصميم محتاجه فعلًا (من غير ما يكبّر صورة صغيرة).
 * - بيحوّل WebP لو GD على السيرفر بيدعمها — وإلا بيفضل بنفس النوع (PNG/JPEG) بس أصغر.
 * - الشفافية في PNG/WebP بتفضل زي ما هي · صور الموبايل بتتلف صح (EXIF).
 * - SVG / ICO / GIF ما بتتلمسش · لو النتيجة مش أصغر ← بيسيب الأصل.
 * - بيتقفل من: اللوحة ← الصور والفيديو ← "تصغير صور الواجهة".
 */
class ImageSlim
{
    public const QUALITY = 82;

    private const MAX_PIXELS = 40_000_000;   // أكبر من كده GD ممكن يقع من الذاكرة ← نسيبها

    public static function enabled(): bool
    {
        return (bool) rescue(fn () => app(\Modules\Catalog\Settings\MediaSettings::class)->slim_uploads, true, false);
    }

    /**
     * @return string المسار الجديد (ممكن الامتداد يبقى .webp) — أو نفس المسار لو ما اتغيّرش حاجة
     */
    public static function shrink(Filesystem $disk, ?string $path, int $maxW, int $maxH, bool $deleteOriginal = true): ?string
    {
        if (! $path || ! self::enabled() || ! function_exists('imagecreatefromstring')) {
            return $path;
        }
        $result = self::process((string) $disk->get($path), $maxW, $maxH, strtolower(pathinfo($path, PATHINFO_EXTENSION)));
        if ($result === null) {
            return $path;
        }
        [$bytes, $ext] = $result;
        $new = preg_replace('/\.[^.\/]+$/', '', $path) . '.' . $ext;
        if ($new !== $path && $disk->exists($new)) {
            $new = preg_replace('/\.[^.\/]+$/', '', $path) . '-' . substr(md5($bytes), 0, 6) . '.' . $ext;
        }
        $disk->put($new, $bytes, 'public');
        if ($new !== $path && $deleteOriginal) {
            $disk->delete($path);
        }

        return $new;
    }

    /** @return array{0:string,1:string}|null [البايتات, الامتداد] — null = سيب الأصل */
    public static function process(string $bytes, int $maxW, int $maxH, string $ext = ''): ?array
    {
        if ($bytes === '' || in_array($ext, ['svg', 'ico', 'gif'], true)) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return null;
        }
        if ($info[2] === IMAGETYPE_JPEG) {
            $src = self::orient($src, $bytes);
        }
        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1, $maxW / $w, $maxH / $h);
        [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        if (function_exists('imagewebp') && (gd_info()['WebP Support'] ?? false)) {
            imagewebp($dst, null, self::QUALITY);
            $outExt = 'webp';
        } elseif ($info[2] === IMAGETYPE_PNG) {
            imagepng($dst, null, 8);
            $outExt = 'png';
        } else {
            imagejpeg($dst, null, 85);
            $outExt = 'jpg';
        }
        $out = (string) ob_get_clean();

        // ما صغّرناش المقاس والنتيجة مش أخف ← الأصل أحسن
        if ($out === '' || ($scale >= 1 && strlen($out) >= strlen($bytes))) {
            return null;
        }

        return [$out, $outExt];
    }

    /**
     * FIX-92: ' width="…" height="…"' لصورة من الموقع (/storage/… أو ملف في public/) — عشان الصفحة ما تتنططش وهي بتحمّل.
     * المقاس بيتقري من الملف مرة واحدة ويتحفظ في الكاش (بيتغيّر لوحده لو الملف اتغيّر). رابط بره أو ملف مش موجود ← ''.
     */
    public static function attrs(?string $url): string
    {
        $file = self::localFile($url);
        if (! $file) {
            return '';
        }
        $wh = rescue(fn () => \Illuminate\Support\Facades\Cache::rememberForever('imgdims:' . md5($file . '|' . filemtime($file)), function () use ($file) {
            $i = @getimagesize($file);

            return $i ? [$i[0], $i[1]] : null;
        }), null, false);

        return $wh ? ' width="' . (int) $wh[0] . '" height="' . (int) $wh[1] . '"' : '';
    }

    private static function localFile(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $path = (string) parse_url($url, PHP_URL_PATH);
        $host = parse_url($url, PHP_URL_HOST);
        if ($host && $host !== parse_url((string) config('app.url'), PHP_URL_HOST) && $host !== request()->getHost()) {
            return null;
        }
        $path = rawurldecode($path);
        if (str_contains($path, '..')) {
            return null;
        }
        $file = str_starts_with($path, '/storage/') ? storage_path('app/public/' . substr($path, 9)) : public_path(ltrim($path, '/'));

        return is_file($file) && ! str_ends_with(strtolower($file), '.svg') ? $file : null;
    }

    /** صور الموبايل: الكاميرا بتكتب الاتجاه في EXIF بدل ما تلف الصورة */
    private static function orient(\GdImage $img, string $bytes): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $o = (int) (@exif_read_data('data://image/jpeg;base64,' . base64_encode($bytes))['Orientation'] ?? 1);

        return match ($o) {
            3 => imagerotate($img, 180, 0) ?: $img,
            6 => imagerotate($img, -90, 0) ?: $img,
            8 => imagerotate($img, 90, 0) ?: $img,
            default => $img,
        };
    }
}
