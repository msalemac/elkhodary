<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Models\Category;
use Tests\TestCase;

/** FIX-105: فلاتر المعرض (/shop?cat=) = نفس فلاتر صفحة القسم · الفلتر بيشتغل ومحتفظ بالقسم · زرار "اعرض N صنف" في الدرج */
class Fix105FiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_category_has_working_filters(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $this->seed('Modules\Catalog\Database\Seeders\DemoSeeder');

        $top = Category::query()->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order')->first();
        $html = $this->get('/shop?cat=' . $top->slug)->assertOk()->getContent();
        $this->assertStringContainsString('id="filtPanel"', $html);
        $this->assertStringContainsString('<input type="hidden" name="cat" value="' . $top->slug . '">', $html);
        $this->assertStringContainsString('class="filt-foot"', $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex', $html);

        // نفس العدد اللي في صفحة القسم نفسها
        $cat = $this->get(\Modules\Catalog\Support\Storefront::categoryUrl($top))->assertOk()->getContent();
        $this->assertSame(substr_count($cat, '<article class="card">'), substr_count($html, '<article class="card">'));
        $this->assertStringContainsString('class="filt-foot"', $cat);
        $this->assertStringNotContainsString('name="cat"', $cat);

        // فلتر بقيمة مش موجودة ← صفر نتايج، والقسم لسه مختار
        preg_match('/name="f\[([a-z_]+)\]/', $html, $m);
        if ($m) {
            $none = $this->get('/shop?cat=' . $top->slug . '&f[' . $m[1] . '][]=___')->assertOk()->getContent();
            $this->assertSame(0, substr_count($none, '<article class="card">'));
            $this->assertStringContainsString('<b>' . e($top->name) . '</b>', substr($none, strpos($none, '<b>', strpos($none, 'aria-current="page"')), strlen(e($top->name)) + 7));   // FIX-106: القسم المختار في أيقونات الأقسام
        }
        $this->assertStringContainsString('.filt-foot{display:flex', file_get_contents(public_path('css/store.css')));

        // FIX-106: "الكل" ليه فلاتر (الحالة + بتقرير فحص) وأيقونات الأقسام
        $all = $this->get('/shop')->assertOk()->getContent();
        $this->assertStringContainsString('id="filtPanel"', $all);
        $this->assertStringContainsString('class="shop-cats', $all);
        $cond = \Modules\Catalog\Models\Condition::query()->where('is_visible', true)->first();
        if ($cond) {
            $by = $this->get('/shop?c=' . $cond->key)->assertOk()->getContent();
            $this->assertLessThanOrEqual(substr_count($all, '<article class="card">'), substr_count($by, '<article class="card">'));
            $this->assertStringContainsString('<span class="fcount">1</span>', $by);
            $this->assertStringContainsString('<meta name="robots" content="noindex', $by);
        }
    
    }

    public function test_shop_tiles_and_categories_come_from_the_panel(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $tops = Category::query()->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order')->get();
        $this->assertGreaterThan(1, $tops->count());
        $s = app(\Modules\System\Settings\StoreSettings::class);

        $s->shop_tiles = false; $s->shop_categories = [$tops[0]->id]; $s->save();
        $html = $this->get('/shop')->assertOk()->getContent();
        $this->assertStringNotContainsString('class="shop-cats', $html);   // قسم واحد بس ← مفيش أيقونات أقسام
        $this->get('/shop?cat=' . $tops[1]->slug)->assertOk()->assertDontSee('<input type="hidden" name="cat"', false);   // القسم المخفي مش بيتفلتر

        $s->shop_categories = []; $s->save();
        $this->get('/shop')->assertOk()->assertSee('class="shop-cats no-ic"', false);
        $s->shop_tiles = true; $s->save();
        $this->get('/shop')->assertOk()->assertSee('class="shop-cats "', false);
    }
}
