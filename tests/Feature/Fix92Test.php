<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Settings\FitmentSettings;
use Modules\System\Support\ImageSlim;
use Tests\TestCase;

/** FIX-92: البيانات المنظمة (@context) · الكانونيكال · سطر "اختار لعربيتك" بدل الصندوق في الأقسام · مقاسات الصور */
class Fix92Test extends TestCase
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

    /** @return array<int, array<string, mixed>> */
    private static function ld(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($j) => json_decode($j, true, 512, JSON_THROW_ON_ERROR), $m[1]);
    }

    public function test_breadcrumb_schema_is_valid_json_with_context(): void
    {
        $html = $this->get('/rims')->assertOk()->getContent();
        $this->assertStringNotContainsString('\u003C?php', $html, 'كود PHP خام في الـ JSON-LD');
        $crumbs = collect(self::ld($html))->firstWhere('@type', 'BreadcrumbList');
        $this->assertNotNull($crumbs);
        $this->assertSame('https://schema.org', $crumbs['@context']);
        $this->assertNotEmpty($crumbs['itemListElement']);
    }

    public function test_no_php_leak_in_any_schema_block(): void   // FIX-93: كل الصفحات اللي فيها JSON-LD
    {
        $this->seed('Modules\Services\Database\Seeders\ServicesSeeder');
        $this->seed('Modules\Services\Database\Seeders\FaqSeeder');
        $svc = \Modules\Services\Models\Service::query()->where('is_visible', true)->first();
        foreach (array_filter(['/', '/rims', '/faq', '/services', $svc ? route('services.show', $svc->slug, false) : null]) as $u) {
            $r = $this->get($u);
            if ($u === '/faq' && $r->status() === 404) {   // مفيش أسئلة في قاعدة الاختبار ← الصفحة مقفولة
                continue;
            }
            $this->assertSame(200, $r->status(), $u);
            $html = $r->getContent();
            $this->assertStringNotContainsString('\u003C?php', $html, $u);
            foreach (self::ld($html) as $j) {
                $this->assertSame('https://schema.org', $j['@context'] ?? null, $u . ' ' . ($j['@type'] ?? '?'));
            }
        }
    }

    public function test_canonical_ignores_index_php_case_and_host(): void
    {
        config(['app.url' => 'https://elkhodary.net']);
        foreach (['/rims', '/RIMS'] as $u) {
            $this->get($u)->assertOk()->assertSee('<link rel="canonical" href="https://elkhodary.net/rims">', false);
        }
        $this->get('http://www.elkhodary.net/rims')->assertSee('<link rel="canonical" href="https://elkhodary.net/rims">', false);
        $this->get('/')->assertSee('<link rel="canonical" href="https://elkhodary.net">', false);
        foreach (['http://www.elkhodary.net/index.php/rims' => 'https://elkhodary.net/rims', 'https://elkhodary.net/index.php' => 'https://elkhodary.net',
            'https://elkhodary.net/rims/%D8%AC%D8%AF%D9%8A%D8%AF' => 'https://elkhodary.net/rims/%D8%AC%D8%AF%D9%8A%D8%AF'] as $in => $want) {
            $this->app->instance('request', \Illuminate\Http\Request::create($in));
            $this->assertSame($want, \Modules\System\Support\Canonical::url(), $in);
        }
    }

    public function test_categories_show_small_line_not_big_box(): void
    {
        $s = app(FitmentSettings::class);
        $s->finder_enabled = true;
        $s->save();
        $this->assertContains('categories_line', $s->widget_places, 'الـ migration بيضيف السطر');
        $this->assertNotContains('categories', $s->widget_places, 'والصندوق الكبير اتشال');

        $html = $this->get('/rims')->assertOk()->getContent();
        $this->assertStringContainsString('class="fit-line"', $html);
        $this->assertStringNotContainsString('class="fitbox-title"', explode('class="fw-dialog"', $html)[0], 'مفيش صندوق فوق الصفحة');

        // ترجيع الصندوق من اللوحة ← السطر يختفي (الصندوق نفسه محتاج بيانات عربيات، مش في قاعدة الاختبار)
        $s->widget_places = ['categories'];
        $s->save();
        $this->assertTrue(\Modules\Catalog\Support\Fitment\Widget::top('categories'));
        $this->assertStringNotContainsString('class="fit-line"', $this->get('/rims')->getContent());
    }

    public function test_image_size_attrs(): void
    {
        $dir = storage_path('app/public/test-dims');
        @mkdir($dir, 0777, true);
        $im = imagecreatetruecolor(120, 80);
        imagepng($im, $dir . '/a.png');
        try {
            $this->assertSame(' width="120" height="80"', ImageSlim::attrs(url('/storage/test-dims/a.png')));
            $this->assertSame('', ImageSlim::attrs('https://i.ytimg.com/vi/x/hqdefault.jpg'), 'رابط بره ← من غير مقاس');
            $this->assertSame('', ImageSlim::attrs(url('/storage/test-dims/missing.png')));
            $this->assertSame('', ImageSlim::attrs(url('/storage/../.env')));
        } finally {
            @unlink($dir . '/a.png');
            @rmdir($dir);
        }
    }
}
