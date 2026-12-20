<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Catalog\Models\Category;
use Modules\Content\Filament\Resources\HomeLayouts\Pages\EditHomeLayout;
use Modules\Content\Models\HomeBox;
use Modules\Content\Models\HomeLayout;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** FIX-68: بوكس الأقسام — اختيار الأقسام وترتيبها · حجم الأيقونة · مربعات إضافية */
class HomeCategoriesBoxTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_box_settings_save_and_render(): void
    {
        $db = (string) (getenv('DB_DATABASE') ?: '');
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', $db, 'قاعدة الاختبار لازم اسمها يخلص بـ _test');
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        $this->seed('Modules\Content\Database\Seeders\HomeGridSeeder');
        Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $u = User::factory()->create(['username' => 'qa_dev']);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $this->actingAs($u);
        Filament::setCurrentPanel('admin');

        $home = HomeLayout::published();
        $box = HomeBox::where('type', 'categories')->whereHas('row', fn ($r) => $r->where('layout_id', $home->id))->firstOrFail();
        $rims = Category::where('slug', 'rims')->value('id');
        $tires = Category::where('slug', 'tires')->value('id');
        $p = "data.rows.record-{$box->row_id}.boxes.record-{$box->id}.settings";

        $lw = Livewire::test(EditHomeLayout::class, ['record' => $home->getRouteKey()])
            ->set("$p.category_ids", [(string) $rims, (string) $tires])
            ->set("$p.icon_size", 'xl');
        $lw->set("$p.extra", ['a' => ['icon' => 'paint-brush', 'title' => 'تجديد الجنوط', 'text' => 'دهان فرن', 'url' => '/services']])
            ->call('save')->assertHasNoErrors();

        $box->refresh();
        $this->assertSame('xl', $box->opt('icon_size'));
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('--cols:3;--ci:52px', $html);
        // الترتيب: جنوط قبل كاوتش، وبعدهم المربع الإضافي
        $this->assertMatchesRegularExpression('/جنوط.*كاوتش.*تجديد الجنوط/s', substr($html, strpos($html, 'class="cats"'), 4000));
    }
}
