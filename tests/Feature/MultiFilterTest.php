<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Support\CategoryListing;
use Modules\System\Support\Demo;
use Tests\TestCase;

/** F-87: فلتر بأكتر من قيمة (13 أو 14) + مجموعة الأصناف التجريبية لوحدها */
class MultiFilterTest extends TestCase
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
        Demo::seedGroup('items');   // من غير تسجيل دخول زي demo:seed من الترمينال (موظف من غير صلاحية نشر = مستني مراجعة)
    }

    public function test_values_parser(): void
    {
        $this->assertSame(['13', '14'], CategoryListing::values(['13', '14', '', '13']));
        $this->assertSame(['15', '16'], CategoryListing::values('15, 16'));
        $this->assertSame([], CategoryListing::values(null));
        $this->assertCount(20, CategoryListing::values(range(1, 50)));
    }

    public function test_items_group_and_multi_value_filter(): void
    {
        $this->assertTrue(Demo::groupSeeded('items'));
        $this->assertGreaterThanOrEqual(15, DB::table('demo_records')->where('group', 'items')->count());

        $one = $this->get('/rims?f[rim_diameter][]=13')->assertOk();
        $both = $this->get('/rims?f[rim_diameter][]=13&f[rim_diameter][]=14')->assertOk();
        $comma = $this->get('/rims?f[rim_diameter]=13,14')->assertOk();

        $both->assertSee('القطر 13 بوصة أو 14 بوصة', false);
        $count = fn ($r) => substr_count($r->getContent(), '<article class="card">');
        $this->assertGreaterThan($count($one), $count($both));
        $this->assertSame($count($both), $count($comma));

        Demo::clear('items');
        $this->assertFalse(Demo::groupSeeded('items'));
    }
}
