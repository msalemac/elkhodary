<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Modules\Catalog\Filament\Pages\FitmentAdvisor;
use Modules\Catalog\Models\CarMake;
use Modules\Content\Filament\Resources\HomeLayouts\Pages\EditHomeLayout;
use Modules\Content\Models\HomeBox;
use Modules\Content\Models\HomeLayout;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * FIX-61..64: أخطاء اللوحة اللي اتصلحت — لو رجعت، الاختبار ده يقع.
 * التشغيل: php artisan test --filter=PanelRegressionTest (محتاج MySQL/MariaDB — شوف docs/03 §اختبارات)
 */
class PanelRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        // RefreshDatabase بيمسح القاعدة كلها ← ممنوع يشتغل على قاعدة الموقع (لازم اسمها يخلص بـ _test)
        $db = (string) (getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? ''));
        if ((getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? '')) === 'mysql' && ! str_ends_with($db, '_test')) {
            $this->fail("قاعدة الاختبار لازم اسمها يخلص بـ _test — الحالية: {$db}");
        }
        parent::setUp();
        // StockIndex بيحفظ الأصناف في static لحد آخر العملية ← كل اختبار يبدأ من غيره
        (new \ReflectionProperty(\Modules\Catalog\Support\Fitment\StockIndex::class, 'cache'))->setValue(null, null);
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('الاختبارات دي محتاجة MySQL (زي السيرفر) — DB_CONNECTION=mysql');
        }
        foreach (['Modules\Catalog\Database\Seeders\CatalogSeeder', 'Modules\Content\Database\Seeders\HomeGridSeeder'] as $seeder) {
            $this->seed($seeder);
        }
        Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $user = User::factory()->create(['username' => 'qa_dev']);
        $user->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $this->actingAs($user);
        Filament::setCurrentPanel('admin');
    }

    /** FIX-61: عنوان بوكس الواجهة كان بيتمسح عند الحفظ (خانة متعرّفة 4 مرات بنفس المسار) */
    public function test_home_box_settings_survive_save(): void
    {
        $home = HomeLayout::published();
        $hero = HomeBox::where('type', 'hero')->whereHas('row', fn ($r) => $r->where('layout_id', $home->id))->firstOrFail();

        Livewire::test(EditHomeLayout::class, ['record' => $home->getRouteKey()])
            ->set("data.rows.record-{$hero->row_id}.boxes.record-{$hero->id}.settings.title", 'عنوان اختبار')
            ->call('save')
            ->assertHasNoErrors();

        $hero->refresh();
        $this->assertSame('عنوان اختبار', $hero->opt('title'));
        $this->assertNotEmpty($hero->opt('sub'), 'الوصف اتمسح مع الحفظ');
        $this->assertNotEmpty($hero->opt('button_label'), 'زرار الواجهة اتمسح مع الحفظ');
    }

    /** FIX-61: ممنوع خانتين بنفس المسار في فورم الرئيسية (المستخبية بتمسح الظاهرة) */
    public function test_home_form_has_no_duplicate_state_paths(): void
    {
        $lw = Livewire::test(EditHomeLayout::class, ['record' => HomeLayout::published()->getRouteKey()]);
        $seen = [];
        $walk = function (Schema $schema) use (&$walk, &$seen) {
            foreach ($schema->getComponents(withHidden: true) as $c) {
                if ($c instanceof Field) {
                    $seen[$c->getStatePath()] = ($seen[$c->getStatePath()] ?? 0) + 1;
                }
                foreach (method_exists($c, 'getChildSchemas') ? $c->getChildSchemas(withHidden: true) : [] as $child) {
                    $walk($child);
                }
            }
        };
        $walk($lw->instance()->getSchema('form'));
        $this->assertSame([], array_keys(array_filter($seen, fn ($n) => $n > 1)));
    }

    /** FIX-63: "حدث خطأ" في مستشار المقاسات لما الجنط محتاج فلانشة/رينج/طرد */
    public function test_fitment_advisor_with_car_selected(): void
    {
        Artisan::call('fitment:import-ankusi', ['--file' => base_path('tests/fixtures/cars-sample.csv'), '--yes' => true]);
        $this->seed(\Modules\Catalog\Database\Seeders\DemoSeeder::class);   // الأصناف بس (من غير مبيعات عشوائية)
        $make = CarMake::where('name', 'Hyundai')->firstOrFail();

        Livewire::test(FitmentAdvisor::class)
            ->set('data.make', (string) $make->id)->assertOk()
            ->set('data.model', 'elantra')->assertOk()
            ->set('data.year', '2018')->assertOk()
            ->set('data.rim', '17')->assertOk()
            ->assertSee('رينج')   // جنط محتاج رينج سنتر (الحالة اللي كانت بتوقع الصفحة)
            ->set('data.mode', 'size')->set('data.size', '205/55R16')->assertOk();
    }

    /** FIX-66: إعلان شغّال كان بيوقع كل الصفحات (الموديل في الكاش رجع __PHP_Incomplete_Class) */
    public function test_active_ad_slot_survives_cache(): void
    {
        config(['cache.default' => 'file']);   // array مابيعملش serialize ← ما كانش هيبيّن المشكلة
        \Illuminate\Support\Facades\Cache::flush();
        $slot = \Modules\Services\Models\AdSlot::firstOrCreate(['key' => 'header'], ['label' => 'تحت الهيدر']);
        $slot->forceFill(['is_active' => true, 'image' => 'ads/x.svg', 'starts_at' => null, 'ends_at' => null])->save();

        $this->assertSame('ads/x.svg', \Modules\Services\Models\AdSlot::live('header')?->image);   // من الداتابيز
        $this->assertSame('ads/x.svg', \Modules\Services\Models\AdSlot::live('header')?->image);   // من الكاش
    }

    /** FIX-64: صفحة شركات الأساطيل كانت بتطلع 500 */
    public function test_fleet_companies_page_opens(): void
    {
        if (! \Nwidart\Modules\Facades\Module::isEnabled('Fleet')) {
            $this->markTestSkipped('موديول الأساطيل مقفول');
        }
        // الخطأ كان في query الجدول (fn ($q) ← Filament بيبعت المتغير بالاسم $query)
        Livewire::test(\Modules\Fleet\Filament\Resources\FleetCompanies\Pages\ListFleetCompanies::class)->assertOk();
    }

    /** D-4: ⓘ تلقائي لكل خانة وعمود — ومن غير ما يبوّظ شاشات الباكدجات (Shield كانت بتقع) */
    public function test_auto_help_on_fields_and_columns(): void
    {
        Livewire::test(\BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole::class)->assertOk();
        $html = Livewire::test(\Modules\Catalog\Filament\Resources\Customers\Pages\ManageCustomers::class)->html();
        $this->assertStringContainsString('elk-col-help', $html);
        $this->assertStringContainsString('fi-ta-header-cell-tooltip', $html);
        $form = Livewire::test(\Modules\Fleet\Filament\Resources\FleetCompanies\Pages\CreateFleetCompany::class)->html();
        $this->assertGreaterThan(10, substr_count($form, 'help_'));   // زرار ⓘ لكل خانة
        $this->assertNotNull(\Modules\System\Support\Help::get('f.name'));
        $this->assertNotNull(\Modules\System\Support\Help::get('f.fleet_company.tax_no'));
        $c = \Modules\System\Support\HelpAuto::compose('Toggle', 'ظاهر', 'is_visible');
        $this->assertSame('ظاهر', $c['title']);
    }
}
