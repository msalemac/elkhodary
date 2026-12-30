<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Items\ItemResource;
use Modules\Catalog\Filament\Resources\Inquiries\InquiryResource;
use Modules\System\Filament\Pages\ManageDashboard;
use Modules\System\Settings\DashboardSettings;
use Modules\System\Support\QuickLinks;
use Modules\System\Support\Roles;
use Tests\TestCase;

/** FIX-136: أزرار الدخول السريع — كل موظف يشوف اللي عنده صلاحيته بس · المخفي ما يظهرش · بتتحفظ من اللوحة */
class Fix136QuickLinksTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): \App\Models\User
    {
        $u = \App\Models\User::factory()->create(['username' => 'qa_' . $role, 'is_active' => true]);
        $u->assignRole($role);

        return $u;
    }

    public function test_buttons_follow_permissions(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions'])->run();
        $this->seed(\Modules\System\Database\Seeders\RolesSeeder::class);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        \Filament\Facades\Filament::setCurrentPanel('admin');

        $labels = fn () => array_column(QuickLinks::forUser(), 'label');

        $this->actingAs($this->user(Roles::DATA_ENTRY));
        $this->assertSame(['الأصناف'], $labels(), 'مدخل البيانات: الأصناف بس');

        $this->actingAs($this->user(Roles::MANAGER));
        $this->assertContains('الاستفسارات', $labels());
        $this->assertContains('الأصناف', $labels());

        $s = app(DashboardSettings::class);
        $s->quick_links = [['target' => InquiryResource::class, 'label' => 'استفسار جديد', 'visible' => true], ['target' => ItemResource::class, 'visible' => false]];
        $s->save();
        $this->assertSame(['استفسار جديد'], $labels());

        $s->quick_enabled = false;
        $s->save();
        $this->assertSame([], $labels());
    }

    public function test_panel_page_saves(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $this->actingAs($this->user(config('filament-shield.super_admin.name', 'developer')));
        \Filament\Facades\Filament::setCurrentPanel('admin');

        $this->assertArrayHasKey(ItemResource::class, QuickLinks::targets());
        Livewire::test(ManageDashboard::class)
            ->fillForm(['quick_enabled' => true, 'quick_links' => [['target' => ItemResource::class, 'label' => 'ضيف صنف', 'icon' => null, 'color' => null, 'visible' => true]]])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('ضيف صنف', app(DashboardSettings::class)->refresh()->quick_links[0]['label'] ?? null);
        $sec = app(\Modules\System\Settings\SecuritySettings::class);
        $sec->mfa_enabled = false;
        $sec->mfa_required_roles = [];
        $sec->save();
        \DB::table('settings')->updateOrInsert(['group' => 'setup', 'name' => 'completed'], ['payload' => 'true', 'locked' => false]);
        $this->get(\Filament\Pages\Dashboard::getUrl())->assertOk()->assertSee('ضيف صنف')->assertSee('elk-quick', false);
    }
}
