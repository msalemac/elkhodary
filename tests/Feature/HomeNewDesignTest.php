<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Content\Models\HomeLayout;
use Tests\TestCase;

/** FIX-97: home:new-design — نسخة جديدة مش منشورة · الترتيب · مربعات الخدمات وشغلنا · من غير أقسام متكررة · المنشورة زي ما هي */
class HomeNewDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_builds_unpublished_copy_in_new_order(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $this->seed('Modules\Content\Database\Seeders\HomeGridSeeder');
        $pub = HomeLayout::published();
        $before = $pub->rows()->with('boxes')->get()->toJson();

        $this->artisan('home:new-design')->assertSuccessful();
        $this->artisan('home:new-design')->assertSuccessful();   // اسم متكرر ← بيتزوّد عليه التاريخ

        $new = HomeLayout::latest('id')->first();
        $this->assertFalse($new->is_published);
        $this->assertSame($pub->id, HomeLayout::published()->id);
        $this->assertSame($before, $pub->rows()->with('boxes')->get()->toJson());
        $this->assertSame(2, HomeLayout::where('name', 'like', 'التصميم الجديد — الخضري%')->count());

        $types = $new->rows()->with('boxes')->orderBy('sort_order')->get()->map(fn ($r) => $r->boxes->sortBy('slot')->first()->type)->all();
        $this->assertSame(1, count(array_keys($types, 'categories')));
        $this->assertNotContains('search', $types);
        $order = array_values(array_intersect($types, ['hero', 'categories', 'fitment', 'items', 'services', 'why']));
        $this->assertSame(array_values(array_unique($order)), array_slice(array_values(array_unique($order)), 0));
        $this->assertSame($types[0], 'hero');
        if (in_array('contact', $types, true)) {
            $this->assertSame('contact', end($types));
        }
        $cats = $new->rows()->with('boxes')->get()->flatMap->boxes->firstWhere('type', 'categories');
        $urls = array_column((array) $cats->opt('extra', []), 'url');
        $this->assertContains('/services', $urls);
        $this->assertContains('/our-work', $urls);

        $this->get('/')->assertOk();
    }
}
