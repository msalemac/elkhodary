<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Support\Storefront;
use Modules\System\Settings\StoreSettings;
use Tests\TestCase;

/** FIX-115: شريط أيقونات الأقسام — مقفول افتراضيًا · الصفحات والأقسام من اللوحة · القسم الحالي متعلّم */
class Fix115CatBarTest extends TestCase
{
    use RefreshDatabase;

    public function test_cat_bar_follows_panel_places_and_categories(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');

        $tops = Category::query()->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order')->get();
        $this->assertGreaterThan(1, $tops->count());
        $first = $tops->first();
        $catUrl = parse_url(Storefront::categoryUrl($first), PHP_URL_PATH);

        $this->get('/contact')->assertOk()->assertDontSee('cat-bar', false);   // الافتراضي مقفول

        $s = app(StoreSettings::class);
        $s->cat_bar_places = ['contact', 'categories'];
        $s->save();
        $contact = $this->get('/contact')->assertOk()->getContent();
        $this->assertStringContainsString('class="ftools cat-bar"', $contact);
        foreach ($tops as $c) {
            $this->assertStringContainsString('<b>' . e($c->name) . '</b>', $contact);
        }
        $this->get('/our-work')->assertDontSee('cat-bar', false);   // مش متعلّمة
        $this->assertStringContainsString('<b>الخدمات</b>', $contact);   // FIX-117: المربعات الإضافية الجاهزة
        $this->assertStringContainsString('<b>شغلنا</b>', $contact);

        $cat = $this->get(rawurldecode($catUrl))->assertOk()->getContent();
        $bar = substr($cat, strpos($cat, 'cat-bar'), 3000);
        $this->assertMatchesRegularExpression('#<a href="[^"]*' . preg_quote($catUrl, '#') . '" class="ft-card on" style="[^"]*"\s+aria-current="page"#u', rawurldecode($bar));   // القسم الحالي

        $s->cat_bar_categories = [$first->id];
        $s->save();
        $one = $this->get('/contact')->getContent();
        $bar = substr($one, strpos($one, 'cat-bar'), 2000);
        $this->assertStringContainsString('<b>' . e($first->name) . '</b>', $bar);
        $s->cat_bar_extra = [['icon' => 'wrench', 'title' => 'الخدمات', 'url' => '/services', 'color' => 'bad', 'visible' => false]];
        $s->save();
        $one = $this->get('/contact')->getContent();
        $bar = substr($one, strpos($one, 'cat-bar'), 4000);
        $this->assertSame(1, substr_count(substr($bar, 0, strpos($bar, '</nav>')), '<a '));   // قسم واحد · المربع المخفي مش ظاهر
    }
}
