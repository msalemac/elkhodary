<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Catalog\Filament\Pages\ManageFitment;
use Modules\Catalog\Settings\FitmentSettings;
use Tests\TestCase;

/** FIX-131: الشريط يتقفل من كل الأماكن والحفظ ينجح حتى لو فيه مكان قديم متخزن (fitbox) */
class Fix131ToolsBarOffTest extends TestCase
{
    use RefreshDatabase;

    public function test_tools_bar_can_be_turned_off(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $u = \App\Models\User::factory()->create(['username' => 'qa_tb', 'is_active' => true]);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $this->actingAs($u);
        \Filament\Facades\Filament::setCurrentPanel('admin');

        $s = app(FitmentSettings::class);
        $s->tools_places = ['fitbox', 'categories'];   // زي اللي على السيرفر
        $s->save();

        Livewire::test(ManageFitment::class)
            ->assertSchemaStateSet(['tools_places' => ['categories']])
            ->fillForm(['tools_places' => []])
            ->call('save')->assertHasNoFormErrors();
        $s = app(FitmentSettings::class)->refresh();
        $this->assertSame([], $s->tools_places);
        $this->assertFalse(\Modules\Catalog\Support\Fitment\Widget::toolsAt('categories'));
    }
}
