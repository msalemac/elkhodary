<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Settings\FitmentSettings;
use Modules\Catalog\Support\Fitment\Widget;
use Tests\TestCase;

/** FIX-69: أماكن صندوق "اختار لعربيتك" */
class FitmentWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_path_patterns(): void
    {
        $this->assertTrue(Widget::match(['/services/*'], 'services/hunter'));
        $this->assertTrue(Widget::match(['services'], 'services'));
        $this->assertFalse(Widget::match(['/services/*'], 'servicesx'));
        $this->assertFalse(Widget::match(['/'], 'tires'));       // "/" = الرئيسية بس
        $this->assertTrue(Widget::match(['/'], ''));
        $this->assertFalse(Widget::match([], 'tires'));
    }

    public function test_places_and_exclusions_on_pages(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'), 'قاعدة الاختبار لازم اسمها يخلص بـ _test');
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        \Illuminate\Support\Facades\Artisan::call('fitment:import-ankusi', ['--file' => base_path('tests/fixtures/cars-sample.csv'), '--yes' => true]);

        $s = app(FitmentSettings::class);
        $s->finder_enabled = true;
        $s->widget_places = ['categories', 'float'];
        $s->widget_exclude = ['/contact'];
        $s->widget_include = ['/payments'];
        $s->widget_new_tab = true;
        $s->save();

        $tires = $this->get('/tires')->assertOk()->getContent();
        $this->assertStringContainsString('class="fw-top"', $tires);
        $this->assertStringContainsString('data-fw-open', $tires);
        $this->assertStringContainsString('data-newtab="1"', $tires);

        $this->assertStringContainsString('class="fw-top"', $this->get('/payments')->assertOk()->getContent());   // صفحة زيادة
        $contact = $this->get('/contact')->assertOk()->getContent();                                          // ممنوع
        $this->assertStringNotContainsString('data-fit-box', $contact);
        $this->assertStringNotContainsString('class="fw-top"', $this->get('/search')->assertOk()->getContent());   // مش متعلّم عليه
        $this->assertStringNotContainsString('data-fw-open', $this->get('/fitment')->assertOk()->getContent());      // ليها صندوقها
    }

    public function test_admin_page_saves_widget_settings(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $u = \App\Models\User::factory()->create(['username' => 'qa_dev']);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $this->actingAs($u);
        \Filament\Facades\Filament::setCurrentPanel('admin');

        \Livewire\Livewire::test(\Modules\Catalog\Filament\Pages\ManageFitment::class)
            ->set('data.widget_places', ['item', 'float'])
            ->set('data.widget_include', ['/fleet'])
            ->set('data.widget_exclude', ['/contact'])
            ->set('data.widget_icon', 'lg')
            ->set('data.widget_new_tab', true)
            ->set('data.tools_tabs', ['compare', 'read'])
            ->set('data.tools_places', ['item'])
            ->set('data.tools_icon', 'sm')
            ->set('data.tools_new_tab', true)
            ->call('save')->assertHasNoErrors();

        $s = app(FitmentSettings::class)->refresh();
        $this->assertSame(['item', 'float'], $s->widget_places);
        $this->assertSame(['/fleet'], $s->widget_include);
        $this->assertSame('lg', $s->widget_icon);
        $this->assertTrue($s->widget_new_tab);
        $this->assertEqualsCanonicalizing(['compare', 'read'], $s->tools_tabs);
        $this->assertSame(['item'], $s->tools_places);
        $this->assertSame('sm', $s->tools_icon);
        $this->assertTrue($s->tools_new_tab);
    }

    /** FIX-70: شريط الأدوات — الأدوات المختارة، الأماكن، مفيش تكرار، والتاب الجديد من برّه بس */
    public function test_tools_bar(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'), 'قاعدة الاختبار لازم اسمها يخلص بـ _test');
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');

        $s = app(FitmentSettings::class);
        $s->tools_enabled = true;
        $s->tools_locked = false;   // FIX-137: الاختبار ده للأدوات المفتوحة للكل
        $s->finder_enabled = true;
        $s->tools_tabs = ['read', 'compare'];
        $s->tools_places = ['categories'];
        $s->tools_new_tab = true;
        $s->widget_places = [];
        $s->widget_exclude = ['/contact'];
        $s->save();

        $calc = $this->get('/fitment/calculator')->assertOk()->getContent();      // صفحة أداة: الشريط دايمًا، من غير تاب جديد
        $this->assertSame(1, substr_count($calc, 'class="ftools"'));
        $this->assertStringContainsString(route('fitment.compare'), $calc);
        $this->assertStringNotContainsString('_blank', $this->cards($calc));

        $tires = $this->get('/tires')->assertOk()->getContent();                   // مكان متعلّم: الشريط لوحده بتاب جديد، من غير الحاسبة
        $this->assertSame(1, substr_count($tires, 'class="ftools"'));
        $this->assertStringContainsString('target="_blank"', $this->cards($tires));
        $this->assertStringNotContainsString(route('fitment.calculator'), $this->cards($tires));

        \Illuminate\Support\Facades\Artisan::call('fitment:import-ankusi', ['--file' => base_path('tests/fixtures/cars-sample.csv'), '--yes' => true]);
        $s->widget_places = ['categories'];                                          // F-80: الصندوق مابقاش فيه الشريط — الشريط مرة واحدة بس
        $s->tools_places = ['categories'];
        $s->save();
        $this->assertSame(1, substr_count($this->get('/tires')->getContent(), 'class="ftools"'));
        $this->assertStringNotContainsString('class="ftools"', $this->get('/search')->getContent());   // مش متعلّم عليه

        $s->tools_enabled = false;                                                   // الأدوات مقفولة = مفيش شريط
        $s->save();
        $this->assertStringNotContainsString('class="ftools"', $this->get('/tires')->getContent());
    }

    /** F-80: صفحة الأدوات + "اختار لعربيتك" من غير الأدوات + بوكس الرئيسية + خريطة الموقع */
    public function test_tools_page_and_finder_without_tools(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'), 'قاعدة الاختبار لازم اسمها يخلص بـ _test');
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        \Illuminate\Support\Facades\Artisan::call('fitment:import-ankusi', ['--file' => base_path('tests/fixtures/cars-sample.csv'), '--yes' => true]);
        $s = app(FitmentSettings::class);
        $s->tools_enabled = true;
        $s->tools_locked = false;   // FIX-137: الاختبار ده للأدوات المفتوحة للكل
        $s->finder_enabled = true;
        $s->tools_tabs = [];
        $s->tools_places = [];
        $s->save();

        $tools = $this->get('/fitment/tools')->assertOk()->getContent();
        foreach (['fitment.read', 'fitment.calculator', 'fitment.compare'] as $r) {
            $this->assertStringContainsString(route($r), $this->cards($tools));
        }
        $finder = $this->get('/fitment')->assertOk()->getContent();
        $this->assertStringNotContainsString('class="ftools"', $finder);
        $this->assertStringNotContainsString('class="fit-tools"', $finder);
        $this->assertStringContainsString(route('fitment.tools'), $finder);   // لينك "مش عارف مقاسك؟"
        $this->assertStringContainsString(route('fitment.tools'), $this->get('/sitemap.xml')->getContent());

        $s->tools_enabled = false;
        $s->save();
        $this->get('/fitment/tools')->assertNotFound();
        $this->assertNull(\Modules\Content\Support\HomeGrid::data(new \Modules\Content\Models\HomeBox(['type' => 'tools'])));
    }

    /** كروت الشريط بس (من غير لينكات الفوتر وغيره) */
    private function cards(string $html): string
    {
        preg_match_all('~<a [^>]*class="ft-card[^>]*>~s', $html, $m);

        return implode("\n", $m[0]);
    }
}
