<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\System\Settings\SecuritySettings;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** A-1: التحقق بخطوتين — مقفول افتراضيًا، الكود مطلوب لما يتفعّل، وإجباري للأدوار المختارة بس */
class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $db = (string) (getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? ''));
        if ((getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? '')) === 'mysql' && ! str_ends_with($db, '_test')) {
            $this->fail("قاعدة الاختبار لازم اسمها يخلص بـ _test — الحالية: {$db}");
        }
        parent::setUp();
        Filament::setCurrentPanel('admin');
        foreach ([config('filament-shield.super_admin.name', 'developer'), 'manager', 'data_entry'] as $r) {
            Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
        }
    }

    private function user(string $role, ?string $secret = null): User
    {
        $u = User::factory()->create(['username' => 'u_' . uniqid(), 'is_active' => true, 'password' => 'Secret-123']);
        $u->assignRole($role);
        if ($secret) {
            $u->saveAppAuthenticationSecret($secret);
        }

        return $u;
    }

    private function settings(bool $on, array $roles = []): void
    {
        $s = app(SecuritySettings::class);
        $s->mfa_enabled = $on;
        $s->mfa_required_roles = $roles;
        $s->save();
    }

    public function test_code_asked_only_when_enabled(): void
    {
        $g = new Google2FA;
        $secret = $g->generateSecretKey();
        $u = $this->user('manager', $secret);

        $this->settings(false);                                                         // مقفولة ← الباسورد بس
        Livewire::test(Login::class)->set('data.login', $u->username)->set('data.password', 'Secret-123')->call('authenticate');
        $this->assertAuthenticatedAs($u);
        auth()->logout();

        $this->settings(true);                                                          // شغالة ← لازم الكود
        $lw = Livewire::test(Login::class)->set('data.login', $u->username)->set('data.password', 'Secret-123')->call('authenticate');
        $this->assertGuest();
        $lw->set('data.multiFactor.app.code', '000000')->call('authenticate');
        $this->assertGuest();
        $lw->set('data.multiFactor.app.code', $g->getCurrentOtp($secret))->call('authenticate');
        $this->assertAuthenticatedAs($u);
    }

    public function test_required_roles_and_reset(): void
    {
        $this->settings(true, ['manager']);
        $m = $this->user('manager');
        $this->actingAs($m)->get(filament()->getPanel('admin')->getUrl())->assertRedirect(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());

        $e = $this->user('data_entry');                                                 // مش إجباري عليه
        $this->flushSession();                                                          // AuthenticateSession: كل مستخدم بجلسته
        $this->actingAs($e)->get(filament()->getPanel('admin')->getUrl())->assertOk();

        $m->saveAppAuthenticationSecret((new Google2FA)->generateSecretKey());
        $this->assertTrue($m->fresh()->hasTwoFactor());
        $this->assertNotSame($m->fresh()->getAppAuthenticationSecret(), \DB::table('users')->where('id', $m->id)->value('app_authentication_secret'));   // متشفّر
        $m->resetTwoFactor();
        $this->assertFalse($m->fresh()->hasTwoFactor());

        $this->settings(false, ['manager']);                                           // الميزة مقفولة ← مفيش إجبار
        $this->flushSession();
        $this->actingAs($this->user('manager'))->get(filament()->getPanel('admin')->getUrl())->assertOk();
    }
}
