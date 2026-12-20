<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Brand;
use Modules\Catalog\Models\Category;
use Modules\Content\Models\HomeLayout;
use Modules\Content\Models\MenuItem;
use Modules\Content\Models\Page;
use Modules\System\Support\SiteGenerator;
use Tests\TestCase;

/** W-1: توليد الموقع — بيملا الفاضي بس، والرجوع بيمسح اللي اتعمل جديد */
class SiteGeneratorTest extends TestCase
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
    }

    protected function tearDown(): void
    {
        foreach ($this->made ?? [] as $f) {
            @unlink(base_path($f));
        }
        parent::tearDown();
    }

    private array $made = [];

    private function gen(array $opt = []): array
    {
        $r = SiteGenerator::run($opt);
        $this->made[] = $r['backup'];

        return $r;
    }

    public function test_fresh_site_then_existing_data_is_kept(): void
    {
        $r = $this->gen();                                                     // موقع فاضي
        $this->assertTrue(Category::query()->whereNull('parent_id')->where('slug', 'rims')->exists());
        $this->assertGreaterThanOrEqual(5, MenuItem::where('menu', 'header')->count());
        $this->assertLessThanOrEqual(7, MenuItem::where('menu', 'header')->count());
        $this->assertSame(5, Page::count());
        $this->assertTrue($r['layout']->fresh()->is_published);                       // مفيش رئيسية ← اتنشرت
        $this->assertFalse(MenuItem::where('url', '/fleet')->exists());               // الأساطيل مقفولة

        MenuItem::where('menu', 'header')->first()->update(['label' => 'لينك بتاعي']);
        DB::table('settings')->updateOrInsert(['group' => 'fleet', 'name' => 'enabled'], ['payload' => 'true', 'locked' => false]);
        $r2 = $this->gen(['brands' => ['Michelin'], 'categories' => ['new' => [['name' => 'بطاريات', 'parent_id' => null]]]]);
        $this->assertTrue(MenuItem::where('label', 'لينك بتاعي')->exists());          // القايمة ما اتلمستش
        $this->assertFalse(MenuItem::where('url', '/fleet')->exists());
        $this->assertFalse($r2['layout']->fresh()->is_published);                     // فيه منشورة ← مسودة
        $this->assertSame(5, Page::count());

        $this->gen(['rebuild_menus' => true, 'home' => false]);                // من جديد ← الأساطيل ظهرت
        $this->assertTrue(MenuItem::where('url', '/fleet')->exists());
        $this->assertFalse(MenuItem::where('label', 'لينك بتاعي')->exists());

        $kept = SiteGenerator::restore(base_path($r2['backup']));                     // رجوع للتانية
        $this->assertTrue(MenuItem::where('label', 'لينك بتاعي')->exists());
        $this->assertFalse(Brand::where('name', 'Michelin')->exists());
        $this->assertFalse(Category::where('name', 'بطاريات')->exists());
        $this->assertNull(HomeLayout::find($r2['layout']->id));
        $this->assertSame([], $kept);
    }

    public function test_category_visibility_and_command(): void
    {
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $rims = Category::where('slug', 'rims')->firstOrFail();
        $this->gen(['categories' => ['visible' => [$rims->id]], 'home' => false]);
        $this->assertSame(1, Category::where('is_visible', true)->count());
        $this->assertFalse(MenuItem::where('url', '/tires')->exists());

        $this->artisan('site:generate')->expectsOutputToContain('عرض بس')->assertSuccessful();
        $this->artisan('site:generate --restore=nope.json')->assertFailed();
    }
}
