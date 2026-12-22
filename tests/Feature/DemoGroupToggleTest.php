<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\System\Support\Demo;
use Tests\TestCase;

/** FIX-78: مسح مجموعة لوحدها + مفتاح تشغيل الإضافة على الأساسي */
class DemoGroupToggleTest extends TestCase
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
        $this->actingAs(User::factory()->create());
    }

    public function test_clearing_one_group_keeps_the_others(): void
    {
        Demo::seedGroup('inquiries');
        Demo::seedGroup('search');
        $search = DB::table('demo_records')->where('group', 'search')->count();
        $this->assertGreaterThan(1, $search);

        $r = Demo::clear('inquiries');

        $this->assertGreaterThan(0, $r['deleted']);
        $this->assertFalse(Demo::groupSeeded('inquiries'));
        $this->assertTrue(Demo::groupSeeded('search'));
        $this->assertSame($search, DB::table('demo_records')->where('group', 'search')->count());
        $this->assertSame(0, DB::table('demo_records')->where('group', 'inquiries')->count());
    }

    public function test_production_toggle(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertFalse(Demo::allowed());
        $this->artisan('demo:seed', ['--only' => 'inquiries'])->assertFailed();

        Demo::setAllowed(true);
        $this->assertTrue(Demo::allowed());
        $this->artisan('demo:seed', ['--only' => 'inquiries'])->assertSuccessful();

        Demo::setAllowed(false);
        $this->assertFalse(Demo::allowed());
        $this->artisan('demo:clear', ['--only' => 'inquiries', '--yes' => true])->assertSuccessful();
        $this->assertFalse(Demo::groupSeeded('inquiries'));
    }
}
