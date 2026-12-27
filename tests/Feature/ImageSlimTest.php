<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\Settings\MediaSettings;
use Modules\System\Support\ImageSlim;
use Tests\TestCase;

/** FIX-91: تصغير صور الواجهة — مقاس · شفافية · SVG · صورة صغيرة · الأمر للصور القديمة · المفتاح في اللوحة */
class ImageSlimTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $db = (string) (getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? ''));
        if ((getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? '')) === 'mysql' && ! str_ends_with($db, '_test')) {
            $this->fail("قاعدة الاختبار لازم اسمها يخلص بـ _test — الحالية: {$db}");
        }
        parent::setUp();
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        Storage::fake('public');
        Storage::fake('local');
    }

    private static function png(int $w, int $h, bool $alpha = true): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, $alpha ? 127 : 0));
        imagefilledellipse($im, intdiv($w, 2), intdiv($h, 2), intdiv($w, 2), intdiv($h, 2), imagecolorallocatealpha($im, 227, 30, 36, 0));
        for ($i = 0; $i < 400; $i++) {   // تفاصيل عشان الملف يبقى تقيل زي صورة حقيقية
            imagesetpixel($im, random_int(0, $w - 1), random_int(0, $h - 1), imagecolorallocatealpha($im, random_int(0, 255), random_int(0, 255), random_int(0, 255), 0));
        }
        ob_start();
        imagepng($im);

        return (string) ob_get_clean();
    }

    public function test_big_transparent_png_shrinks_and_keeps_alpha(): void
    {
        $disk = Storage::disk('public');
        $disk->put('branding/logo.png', self::png(2400, 1200));

        $new = ImageSlim::shrink($disk, 'branding/logo.png', 600, 300);

        $this->assertNotSame('branding/logo.png', $new);
        $this->assertFalse($disk->exists('branding/logo.png'));
        $info = getimagesizefromstring($disk->get($new));
        $this->assertSame([600, 300], [$info[0], $info[1]]);
        $im = imagecreatefromstring($disk->get($new));
        $this->assertSame(127, (imagecolorat($im, 2, 2) >> 24) & 0x7F, 'الركن لازم يفضل شفاف');
    }

    public function test_svg_and_small_images_untouched(): void
    {
        $disk = Storage::disk('public');
        $disk->put('brands/a.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"/>');
        $this->assertSame('brands/a.svg', ImageSlim::shrink($disk, 'brands/a.svg', 400, 200));

        $tiny = self::png(40, 20);
        $disk->put('brands/tiny.png', $tiny);
        $out = ImageSlim::shrink($disk, 'brands/tiny.png', 400, 200);
        $info = getimagesizefromstring($disk->get($out));
        $this->assertSame([40, 20], [$info[0], $info[1]], 'الصورة الصغيرة ما بتتكبّرش');
        $this->assertLessThanOrEqual(strlen($tiny), strlen($disk->get($out)));
    }

    public function test_switch_off_from_panel_keeps_original(): void
    {
        $s = app(MediaSettings::class);
        $s->slim_uploads = false;
        $s->save();
        $disk = Storage::disk('public');
        $disk->put('categories/x.png', self::png(2000, 2000));
        $this->assertSame('categories/x.png', ImageSlim::shrink($disk, 'categories/x.png', 800, 800));
    }

    public function test_command_dry_run_then_apply_with_backup(): void
    {
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $disk = Storage::disk('public');
        $disk->put('categories/rims.png', self::png(2000, 2000));
        $id = DB::table('categories')->where('key', 'rims')->value('id');
        DB::table('categories')->where('id', $id)->update(['image' => 'categories/rims.png']);

        $this->artisan('media:slim')->assertSuccessful();
        $this->assertSame('categories/rims.png', DB::table('categories')->where('id', $id)->value('image'), 'من غير --yes ما يغيّرش حاجة');

        $this->artisan('media:slim', ['--yes' => true])->assertSuccessful();
        $new = DB::table('categories')->where('id', $id)->value('image');
        $this->assertNotSame('categories/rims.png', $new);
        $this->assertTrue($disk->exists($new));
        $this->assertSame(800, getimagesizefromstring($disk->get($new))[0]);
        $this->assertNotEmpty(Storage::disk('local')->allFiles('slim-backup'), 'الأصل لازم يتحفظ');
        $this->get('/')->assertOk();
    }
}
