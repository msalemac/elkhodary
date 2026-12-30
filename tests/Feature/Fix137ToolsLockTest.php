<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Catalog\Filament\Pages\ManageFitment;
use Modules\Catalog\Settings\FitmentSettings;
use Tests\TestCase;

/** FIX-137: أدوات المقاسات بباسورد — مقفولة = صفحة باسورد + لينكاتها مستخبية · الباسورد الصح يفتح · جديد يقفل تاني · ما يتسجلش في السجل */
class Fix137ToolsLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_tools_locked_by_password(): void
    {
        $s = app(FitmentSettings::class);
        $s->tools_enabled = true;
        $s->tools_tabs = ['read', 'calculator', 'compare'];
        $s->tools_locked = true;
        $s->tools_password = Hash::make('112233');
        $s->save();

        foreach (['/fitment/tools', '/fitment/calculator', '/fitment/read-your-tire', '/fitment/compare'] as $u) {
            $this->get($u)->assertOk()->assertSee('name="password"', false)->assertDontSee('data-fit', false)->assertHeader('X-Robots-Tag', 'noindex');
        }
        $this->get('/sitemap.xml')->assertDontSee('/fitment/calculator');

        $this->post('/fitment/tools/unlock', ['password' => 'غلط', 'to' => '/fitment/calculator'])->assertRedirect('/fitment/calculator')->assertSessionHasErrors('password');
        $this->post('/fitment/tools/unlock', ['password' => '112233', 'to' => 'https://evil.test/x'])->assertRedirect(route('fitment.tools', [], false));
        $this->get('/fitment/calculator')->assertOk()->assertDontSee('name="password"', false);

        // باسورد جديد = الجهاز اللي كان فاتح يتقفل
        $s->tools_password = Hash::make('999999');
        $s->save();
        $this->get('/fitment/calculator')->assertSee('name="password"', false);

        // القفل مقفول = الأدوات للكل
        $s->tools_locked = false;
        $s->save();
        $this->get('/fitment/calculator')->assertOk()->assertDontSee('name="password"', false);
        $this->get('/sitemap.xml')->assertSee('/fitment/calculator');
    }

    public function test_panel_sets_password_and_logs_no_hash(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $u = \App\Models\User::factory()->create(['username' => 'qa_tl', 'is_active' => true]);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $this->actingAs($u);
        \Filament\Facades\Filament::setCurrentPanel('admin');

        Livewire::test(ManageFitment::class)
            ->fillForm(['tools_locked' => true, 'tools_password' => 'NewPass-77', 'tools_unlock_hours' => 24])
            ->call('save')->assertHasNoFormErrors();
        $s = app(FitmentSettings::class)->refresh();
        $this->assertTrue($s->tools_locked);
        $this->assertTrue(Hash::check('NewPass-77', $s->tools_password));
        $this->assertSame(24, $s->tools_unlock_hours);

        // حفظ تاني من غير باسورد = الباسورد زي ما هو
        Livewire::test(ManageFitment::class)->fillForm(['tools_unlock_hours' => 4])->call('save')->assertHasNoFormErrors();
        $this->assertTrue(Hash::check('NewPass-77', app(FitmentSettings::class)->refresh()->tools_password));

        $log = json_encode(\Spatie\Activitylog\Models\Activity::query()->where('log_name', 'settings')->pluck('properties'));
        $this->assertStringNotContainsString('$2y$', $log);
    }
}
