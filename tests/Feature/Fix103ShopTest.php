<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Models\Category;
use Tests\TestCase;

/** FIX-103: /shop (المعرض) — كل المنتجات · فلتر القسم بفروعه · الترتيب · noindex للأقدم/الصفحات · شريط الموبايل · السايت ماب */
class Fix103ShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_lists_items_and_filters_by_top_category(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $this->seed('Modules\Catalog\Database\Seeders\DemoSeeder');

        $all = $this->get('/shop')->assertOk();
        $all->assertSee('<section class="band catpage">', false);
        $total = substr_count($all->getContent(), '<article class="card">');
        $this->assertGreaterThan(0, $total);

        $top = Category::query()->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order')->first();
        $one = $this->get('/shop?c=' . $top->slug)->assertOk()->getContent();
        $this->assertLessThanOrEqual($total, substr_count($one, '<article class="card">'));
        $this->assertStringContainsString('class="on">' . e($top->name), $one);

        $this->get('/shop?sort=old')->assertOk()->assertSee('<meta name="robots" content="noindex', false);
        $this->get('/shop?c=no-such-cat')->assertOk();

        $this->assertStringContainsString(route('store.shop'), $this->get('/')->getContent());   // شريط الموبايل ← المعرض
        $this->assertStringContainsString('/shop', $this->get('/sitemap.xml')->getContent());
    }
}
