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
            ->call('save')->assertHasNoErrors();

        $s = app(FitmentSettings::class)->refresh();
        $this->assertSame(['item', 'float'], $s->widget_places);
        $this->assertSame(['/fleet'], $s->widget_include);
        $this->assertSame('lg', $s->widget_icon);
        $this->assertTrue($s->widget_new_tab);
    }
}
