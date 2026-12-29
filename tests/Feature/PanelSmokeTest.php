<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** FIX-122: كل شاشة في لوحة التحكم (من غير باراميتر) بتفتح من غير 500 — للمطوّر (صلاحيات كاملة) */
class PanelSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_screen_opens(): void
    {
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        $this->assertStringEndsWith('_test', (string) getenv('DB_DATABASE'));
        foreach (['Modules\Catalog\Database\Seeders\CatalogSeeder', 'Modules\Catalog\Database\Seeders\DemoSeeder', 'Modules\Content\Database\Seeders\HomeGridSeeder'] as $s) {
            $this->seed($s);
        }
        Role::firstOrCreate(['name' => config('filament-shield.super_admin.name', 'developer'), 'guard_name' => 'web']);
        $u = User::factory()->create(['username' => 'qa_smoke', 'is_active' => true]);
        $u->assignRole(config('filament-shield.super_admin.name', 'developer'));
        $sec = app(\Modules\System\Settings\SecuritySettings::class);   // من غير كود التحقق (2FA) في الاختبار
        $sec->mfa_enabled = false;
        $sec->mfa_required_roles = [];
        $sec->save();
        \DB::table('settings')->updateOrInsert(['group' => 'setup', 'name' => 'completed'], ['payload' => 'true', 'locked' => false]);   // من غير معالج الإعداد
        $this->actingAs($u);
        Filament::setCurrentPanel('admin');

        $bad = [];
        $codes = [];
        $other = [];
        $n = 0;
        foreach (Route::getRoutes() as $r) {
            $uri = $r->uri();
            if (! str_starts_with($uri, 'admin') || ! in_array('GET', $r->methods(), true) || str_contains($uri, '{') || str_contains($uri, 'logout')) {
                continue;
            }
            $n++;
            $code = $this->get('/' . $uri)->getStatusCode();
            if ($code >= 500) {
                $bad[] = "$code /$uri";
            }
            $codes[$code] = ($codes[$code] ?? 0) + 1;
            if ($code !== 200) {
                $other[] = "$code /$uri";
            }
        }
        // FIX-128: شاشة تعديل القسم (فيها أزرار المقاسات)
        $cat = \Modules\Catalog\Models\Category::where('key', 'rims')->first();
        $this->get(\Modules\Catalog\Filament\Resources\Categories\CategoryResource::getUrl('edit', ['record' => $cat]))->assertOk()->assertSee('اختار مقاسك');
        $this->assertGreaterThan(20, $n);
        $this->assertSame([], $bad, implode("\n", $bad));
        $this->assertGreaterThan(90, $codes[200] ?? 0, implode("\n", $other));   // FIX-127: لازم الشاشات تفتح فعلًا (مش 302/403 من تسجيل الدخول)
    }
}
