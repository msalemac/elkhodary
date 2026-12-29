<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Models\Category;
use Tests\TestCase;

/** FIX-128: أزرار "اختار مقاسك" — من المقاسات الموجودة · الضغطة = فلتر · الخطوة 2 من اللوحة · مقفولة = مفيش */
class Fix128SizeBarTest extends TestCase
{
    use RefreshDatabase;

    public function test_size_buttons_follow_stock_and_panel(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $this->seed('Modules\Catalog\Database\Seeders\DemoSeeder');
        $rims = Category::where('key', 'rims')->whereNull('parent_id')->firstOrFail();
        $rims->update(['size_bar' => ['enabled' => true, 'primary' => 'rim_diameter', 'secondary' => ['pcd'], 'show_secondary' => false, 'counts' => true, 'style' => 'gradient']]);

        $html = $this->get('/rims')->assertOk()->getContent();
        $this->assertStringContainsString('class="szbar sz-gradient"', $html);
        preg_match('#<a href="([^"]+)" class="sz "#', $html, $m);
        $this->assertNotEmpty($m, 'زرار مقاس');
        $url = html_entity_decode($m[1]);
        $this->assertStringContainsString('f%5Brim_diameter%5D', $url);
        $filtered = $this->get(substr($url, strpos($url, '/rims')))->assertOk()->getContent();
        $this->assertStringContainsString('class="sz on"', $filtered);
        $this->assertStringNotContainsString('class="sz-step2"', $filtered);   // الخطوة 2 مقفولة
        // FIX-130: القطر ما يتكررش في الفلتر الجانبي، بس قيمته محفوظة في الفورم · PCD يفضل جنب لما الخطوة 2 مقفولة
        $this->assertStringNotContainsString('id="f-rim_diameter"', $filtered);
        $this->assertStringNotContainsString('name="f[rim_diameter][]" value="', str_replace('type="hidden" name="f[rim_diameter][]"', '', $filtered));
        $this->assertStringContainsString('type="hidden" name="f[rim_diameter][]"', $filtered);

        $rims->update(['size_bar' => array_merge($rims->size_bar, ['show_secondary' => true])]);
        $this->assertStringContainsString('class="sz-step2"', $this->get(substr($url, strpos($url, '/rims')))->getContent());

        // FIX-129: تاب فرعي فيه مقاس واحد بس (الفلتر الجانبي بيختفي) — الأزرار تفضل
        $sub = Category::where('parent_id', $rims->id)->where('is_visible', true)->firstOrFail();
        $item = \Modules\Catalog\Models\Item::whereHas('attributeValues', fn ($q) => $q->whereHas('attribute', fn ($a) => $a->where('key', 'rim_diameter')))->firstOrFail();
        \Modules\Catalog\Models\Item::where('primary_category_id', $sub->id)->whereKeyNot($item->id)->update(['primary_category_id' => $rims->id]);
        $item->update(['primary_category_id' => $sub->id]);
        $item->extraCategories()->detach();
        $this->assertStringContainsString('class="szbar', $this->get(\Modules\Catalog\Support\Storefront::categoryUrl($sub))->assertOk()->getContent());

        $rims->update(['size_bar' => ['enabled' => false]]);
        $this->assertStringNotContainsString('szbar', $this->get('/rims')->getContent());
    }

    public function test_panel_saves_size_bar(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $u = \App\Models\User::factory()->create(['username' => 'qa_sz', 'is_active' => true]);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $this->actingAs($u);
        \Filament\Facades\Filament::setCurrentPanel('admin');
        $tires = Category::where('key', 'tires')->whereNull('parent_id')->firstOrFail();

        \Livewire\Livewire::test(\Modules\Catalog\Filament\Resources\Categories\Pages\EditCategory::class, ['record' => $tires->getRouteKey()])
            ->fillForm(['size_bar.enabled' => true, 'size_bar.primary' => 'tire_diameter', 'size_bar.secondary' => ['tire_width', 'tire_ratio'],
                'size_bar.show_secondary' => false, 'size_bar.counts' => false, 'size_bar.style' => 'rainbow'])
            ->call('save')->assertHasNoFormErrors();
        $cfg = $tires->fresh()->size_bar;
        $this->assertSame('rainbow', $cfg['style']);
        $this->assertFalse($cfg['show_secondary']);
        $this->assertSame(['tire_width', 'tire_ratio'], $cfg['secondary']);
    }
}
