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
        $one = $this->get('/shop?cat=' . $top->slug)->assertOk()->getContent();
        $this->assertLessThanOrEqual($total, substr_count($one, '<article class="card">'));
        $this->assertStringContainsString('<b>' . e($top->name) . '</b>', substr($one, strpos($one, '<b>', strpos($one, 'aria-current="page"')), strlen(e($top->name)) + 7));   // FIX-106: القسم المختار في أيقونات الأقسام

        $this->get('/shop?sort=old')->assertOk()->assertSee('<meta name="robots" content="noindex', false);
        $this->get('/shop?cat=no-such-cat')->assertOk();

        $this->assertStringContainsString(route('store.shop'), $this->get('/')->getContent());   // شريط الموبايل ← المعرض
        $this->assertStringContainsString('/shop', $this->get('/sitemap.xml')->getContent());
    }
}
