<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Catalog\Models\Brand;
use Modules\Catalog\Models\Category;
use Modules\Content\Models\MenuItem;
use Modules\System\Filament\Pages\SetupWizard;
use Modules\System\Support\SiteGenerator;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** W-2: معالج الإعداد — بيفتح لوحده على موقع جديد، وبيحفظ في نفس الإعدادات، وبيولّد الموقع */
class SetupWizardTest extends TestCase
{
    use RefreshDatabase;

    private array $made = [];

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
        Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
    }

    protected function tearDown(): void
    {
        foreach (glob(base_path(SiteGenerator::BACKUP_DIR . '/generate-*.json')) ?: [] as $f) {
            if (filemtime($f) >= $this->started) {
                @unlink($f);
            }
        }
        parent::tearDown();
    }

    private int $started = 0;

    private function dev(): User
    {
        $this->started = time() - 1;
        $u = User::factory()->create(['username' => 'qa_setup', 'is_active' => true]);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));

        return $u;
    }

    public function test_fresh_site_redirects_to_wizard_and_generates(): void
    {
        $this->assertFalse(SetupWizard::completed());                               // موقع جديد
        $this->actingAs($this->dev());
        $this->get(filament()->getPanel('admin')->getUrl())->assertRedirect(SetupWizard::getUrl());
        $this->get(SetupWizard::getUrl())->assertOk()->assertSee('الهوية والتواصل');

        Filament::setCurrentPanel('admin');
        $rims = Category::where('slug', 'rims')->value('id');                         // المعالج عمل الكتالوج الأساسي
        $this->assertNotNull($rims);

        Livewire::test(SetupWizard::class)
            ->set('data.site_name', 'مركز تجربة')
            ->set('data.phones', [['label' => 'المركز', 'number' => '01000000000', 'visible' => true]])
            ->set('data.whatsapp_numbers', [['label' => 'المبيعات', 'number' => '01011111111', 'visible' => true]])
            ->set('data.modules', ['fleet.enabled', 'fitment.finder_enabled'])
            ->set('data.visible', [(string) $rims])
            ->set('data.brands', ['BBS'])
            ->call('finish')->assertHasNoErrors();

        $this->assertTrue(SetupWizard::completed());
        $this->assertSame('مركز تجربة', SiteGenerator::setting('general', 'site_name'));
        $this->assertSame('201011111111', SiteGenerator::setting('contact', 'whatsapp_numbers')[0]['number']);
        $this->assertTrue(SiteGenerator::setting('fleet', 'enabled'));
        $this->assertFalse(SiteGenerator::setting('booking', 'enabled'));
        $this->assertTrue(MenuItem::where('url', '/fleet')->exists());
        $this->assertTrue(MenuItem::where('url', '/rims')->exists());
        $this->assertFalse(MenuItem::where('url', '/tires')->exists());               // الكاوتش اتشال من الظهور
        $this->assertTrue(Brand::where('name', 'BBS')->exists());

        $this->get(filament()->getPanel('admin')->getUrl())->assertOk();              // خلاص ما بيحوّلش
    }

    public function test_only_developer(): void
    {
        $u = User::factory()->create(['username' => 'qa_staff', 'is_active' => true]);
        $u->assignRole(Role::firstOrCreate(['name' => 'data_entry', 'guard_name' => 'web']));
        $this->actingAs($u);
        $this->get(SetupWizard::getUrl())->assertForbidden();
    }
}
