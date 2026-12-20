<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Support\Storefront;
use Modules\Content\Filament\Resources\NotFoundLogs\Pages\ListNotFoundLogs;
use Modules\Content\Models\NotFoundLog;
use Modules\Content\Models\Redirect;
use Modules\System\Filament\Pages\ManageSeo;
use Modules\System\Settings\SeoSettings;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** SEO-1: القوالب · Schema المنتج والإضافي · سجل 404 والتحويل */
class SeoFullTest extends TestCase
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
        \Modules\System\Support\Site::flush();   // كاش static لبيانات الموقع (في الطلب الواحد) — الاختبارات بتشتغل في نفس العملية
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $this->seed('Modules\Catalog\Database\Seeders\DemoSeeder');
        Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $u = User::factory()->create(['username' => 'qa_seo', 'is_active' => true]);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $this->actingAs($u);
        Filament::setCurrentPanel('admin');
    }

    public function test_templates_product_and_extra_schema(): void
    {
        Livewire::test(ManageSeo::class)
            ->set('data.templates.item.title', '{brand} | {title} — {code}')
            ->set('data.schema_enabled', true)
            ->set('data.extra_schema', [['label' => 'غلط', 'where' => 'all', 'json' => '{bad']])
            ->call('save')->assertHasErrors();
        $item = Item::with('brand')->where('status', 'available')->firstOrFail();
        $root = '/' . explode('/', trim(rawurldecode((string) parse_url(Storefront::itemUrl($item), PHP_URL_PATH)), '/'))[0];
        Livewire::test(ManageSeo::class)
            ->set('data.templates.item.title', '{brand} | {title} — {code}')
            ->set('data.schema_enabled', true)
            ->set('data.extra_schema', [['label' => 'faq', 'where' => 'path', 'path' => $root . '/*', 'json' => '{"@context":"https://schema.org","@type":"FAQPage","mainEntity":[]}']])
            ->call('save')->assertHasNoErrors();

        $html = $this->get(Storefront::itemUrl($item))->assertOk()->getContent();
        $expect = trim(($item->brand ? $item->brand->name . ' | ' : '') . $item->title . ' — ' . $item->code);
        $this->assertStringContainsString('<title>' . e($expect), $html);
        $this->assertStringContainsString('"@type":"Product"', $html);
        $this->assertStringNotContainsString('"offers"', $html);                       // السعر مستخبي ← مفيش سعر في الـ Schema
        $this->assertStringContainsString('"@type":"FAQPage"', $html);                 // /{قسم الصنف}/* بيطابق
        $this->assertStringNotContainsString('"@type":"FAQPage"', $this->get('/contact')->getContent());
    }

    public function test_404_log_and_redirect(): void
    {
        $this->get('/old-rims-link', ['Referer' => 'https://facebook.com/post'])->assertNotFound();
        $this->get('/old-rims-link')->assertNotFound();
        $this->get('/wp-login.php')->assertNotFound();
        $log = NotFoundLog::where('path', '/old-rims-link')->firstOrFail();
        $this->assertSame(2, $log->hits);
        $this->assertSame('https://facebook.com/post', $log->referer);
        $this->assertSame(1, NotFoundLog::count());                                   // محاولات الاختراق مش بتتسجل

        Livewire::test(ListNotFoundLogs::class)->callTableAction('redirect', $log, ['to_url' => '/rims', 'status_code' => 301])->assertHasNoTableActionErrors();
        $this->assertSame('redirected', $log->fresh()->status);
        $this->assertSame('/rims', Redirect::where('from_path', '/old-rims-link')->value('to_url'));
        $this->get('/old-rims-link')->assertRedirect(url('/rims'));

        $s = app(SeoSettings::class);
        $s->log_404 = false;
        $s->save();
        $this->get('/another-missing')->assertNotFound();
        $this->assertFalse(NotFoundLog::where('path', '/another-missing')->exists());
    }
}
