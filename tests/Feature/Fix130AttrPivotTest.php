<?php

namespace Tests\Feature;

use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Categories\Pages\EditCategory;
use Modules\Catalog\Filament\Resources\Categories\RelationManagers\AttributesRelationManager;
use Modules\Catalog\Models\Category;
use Tests\TestCase;

/** FIX-130: تعديل خاصية القسم (إجبارية/نسخ/ترتيب) من الجدول بيتحفظ من غير خطأ */
class Fix130AttrPivotTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_pivot_saves(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->seed('Modules\Catalog\Database\Seeders\CatalogSeeder');
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $u = \App\Models\User::factory()->create(['username' => 'qa_pv', 'is_active' => true]);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $this->actingAs($u);
        \Filament\Facades\Filament::setCurrentPanel('admin');
        $rims = Category::where('key', 'rims')->whereNull('parent_id')->firstOrFail();
        $pcd = $rims->catalogAttributes()->where('key', 'pcd')->firstOrFail();

        Livewire::test(AttributesRelationManager::class, ['ownerRecord' => $rims, 'pageClass' => EditCategory::class])
            ->callAction(TestAction::make('edit')->table($pcd), ['is_required' => false, 'is_variant_axis' => false, 'sort_order' => 2])
            ->assertHasNoFormErrors();
        $this->assertFalse((bool) $rims->catalogAttributes()->where('key', 'pcd')->first()->pivot->is_required);
    }
}
