<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Settings\ContactSettings;
use Modules\System\Support\Brand;
use Tests\TestCase;

/** FIX-89: ألوان الشارات · contact في الـ sitemap · label مربوط بالقايمة · مكان زرار واتساب من اللوحة */
class Fix89Test extends TestCase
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
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
    }

    private static function contrastWithWhite(string $hex): float
    {
        $f = fn ($v) => ($v /= 255) <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        [$r, $g, $b] = array_map('hexdec', str_split(substr($hex, 1), 2));

        return 1.05 / (0.2126 * $f($r) + 0.7152 * $f($g) + 0.0722 * $f($b) + 0.05);
    }

    public function test_badge_colors_readable_with_white_text(): void
    {
        foreach (['#22C55E', '#F59E0B', '#FACC15', '#1877F2', '#0284C7', '#E31E24', '#FFFFFF'] as $c) {
            $out = Brand::forWhiteText($c);
            $this->assertGreaterThanOrEqual(4.5, self::contrastWithWhite($out), "{$c} → {$out}");
        }
        $this->assertSame('#111111', Brand::forWhiteText('#111111'));   // غامق أصلًا ← ما يتغيّرش
        $this->assertSame('#E31E24', Brand::forWhiteText('مش لون'));      // قيمة غلط ← الافتراضي
    }

    public function test_sitemap_has_contact_and_payments(): void
    {
        $this->get('/sitemap.xml')->assertOk()
            ->assertSee(url('/contact'), false)
            ->assertSee(url('/payments'), false);
    }

    public function test_fitment_labels_point_to_selects_not_help_button(): void
    {
        $html = $this->get('/fitment')->assertOk()->getContent();
        foreach (['make', 'model', 'year'] as $f) {
            $this->assertStringContainsString('for="fb1-' . $f . '"', $html);
            $this->assertStringContainsString('id="fb1-' . $f . '"', $html);
        }
        $this->assertMatchesRegularExpression('/<h1 class="fitbox-title"/', $html);
    }

    public function test_whatsapp_float_side_from_panel(): void
    {
        $s = app(ContactSettings::class);
        $s->whatsapp_button_enabled = true;
        $s->whatsapp_numbers = [['label' => 'المبيعات', 'number' => '201000000000', 'visible' => true]];
        $s->whatsapp_float_side = 'start';
        $s->save();
        $this->get('/contact')->assertOk()->assertDontSee('fab-end', false);

        $s->whatsapp_float_side = 'end';
        $s->save();
        \Modules\System\Support\Site::flush();   // نفس اللي بيحصل لما الإعداد يتحفظ من اللوحة
        $this->get('/contact')->assertOk()->assertSee('fab fab-end', false);
    }
}
