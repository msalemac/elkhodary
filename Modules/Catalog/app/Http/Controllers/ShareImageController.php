<?php

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Support\Storefront;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * 🖼 صورة المشاركة 1200×630 (CLOSE-3 — 01 §14): /og/{code}.jpg
 * صورة الطقم (قص من النص) + شريط كحلي تحت فيه اللوجو والكود + خط أحمر — GD، بتتعمل أول مرة وتتخزن.
 * الأطقم الظاهرة بس · مفيش أي بيانات داخلية.
 */
class ShareImageController
{
    public const W = 1200;

    public const H = 630;

    public function show(string $code): BinaryFileResponse
    {
        $item = Storefront::query()->where('code', mb_strtoupper($code))->first();
        $media = $item?->getFirstMedia('images');
        abort_unless($item && $media && function_exists('imagecreatetruecolor'), 404);

        $file = 'og/' . $item->code . '-' . $media->id . '-' . $media->updated_at?->timestamp . '.jpg';
        $disk = Storage::disk('public');
        if (! $disk->exists($file)) {
            $disk->makeDirectory('og');
            foreach ($disk->files('og') as $old) {
                if (str_starts_with(basename($old), $item->code . '-')) {
                    $disk->delete($old);
                }
            }
            $src = $media->hasGeneratedConversion('web') ? $media->getPath('web') : $media->getPath();
            $jpg = self::render((string) @file_get_contents($src), $item->code);
            abort_unless($jpg !== null, 404);
            $disk->put($file, $jpg);
        }

        return response()->file($disk->path($file), ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=604800']);
    }

    public static function render(string $bytes, string $code): ?string
    {
        $img = @imagecreatefromstring($bytes);
        if (! $img) {
            return null;
        }
        [$w, $h] = [imagesx($img), imagesy($img)];
        $band = 96;
        $out = imagecreatetruecolor(self::W, self::H);
        $look = \Modules\System\Support\Brand::data();
        [$nr, $ng, $nb] = sscanf($look['secondary'], '#%02x%02x%02x');
        [$rr, $rg, $rb] = sscanf($look['primary'], '#%02x%02x%02x');
        $navy = imagecolorallocate($out, $nr, $ng, $nb);
        $red = imagecolorallocate($out, $rr, $rg, $rb);
        $white = imagecolorallocate($out, 255, 255, 255);
        imagefill($out, 0, 0, $navy);

        // الصورة: قص من النص (cover) في المساحة فوق الشريط
        $areaH = self::H - $band;
        $scale = max(self::W / $w, $areaH / $h);
        $sw = (int) round(self::W / $scale);
        $sh = (int) round($areaH / $scale);
        imagecopyresampled($out, $img, 0, 0, (int) (($w - $sw) / 2), (int) (($h - $sh) / 2), self::W, $areaH, $sw, $sh);
        imagedestroy($img);

        // الشريط: خط أحمر + الكود (حروف لاتيني بخط GD متكبّر) + اللوجو
        imagefilledrectangle($out, 0, $areaH, self::W, $areaH + 6, $red);
        $txt = imagecreatetruecolor(strlen($code) * 9 + 4, 17);
        imagefill($txt, 0, 0, $navy);
        imagestring($txt, 5, 2, 1, $code, $white);
        $k = 3.4;
        imagecopyresampled($out, $txt, 40, $areaH + 20, 0, 0, (int) (imagesx($txt) * $k), (int) (17 * $k), imagesx($txt), 17);
        imagedestroy($txt);

        $logo = rescue(fn () => app(\Modules\System\Settings\GeneralSettings::class)->logo_light, null, false);
        if ($logo && ($lb = @file_get_contents(Storage::disk('public')->path($logo))) && ($li = @imagecreatefromstring($lb))) {
            $lh = $band - 30;
            $lw = (int) round(imagesx($li) * $lh / imagesy($li));
            imagealphablending($out, true);
            imagecopyresampled($out, $li, self::W - $lw - 40, $areaH + 18, 0, 0, $lw, $lh, imagesx($li), imagesy($li));
            imagedestroy($li);
        }

        ob_start();
        imagejpeg($out, null, 85);
        imagedestroy($out);

        return (string) ob_get_clean();
    }
}
