<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Modules\Catalog\Support\StaffAlerts;
use Modules\System\Filament\Pages\ManageStaffNotifications;
use Modules\System\Mail\SystemMessage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** N-1: إشعارات الموظفين — الافتراضي زي ما كان، والأدوار/الأشخاص/المقفول/الإيميل من الشاشة */
class StaffNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $db = (string) (getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? ''));
        if ((getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? '')) === 'mysql' && ! str_ends_with($db, '_test')) {
            $this->fail("قاعدة الاختبار لازم اسمها يخلص بـ _test — الحالية: {$db}");
        }
        parent::setUp();
        if (config('database.default') === 'sqlite') {
            $this->markTestSkipped('محتاج MySQL');
        }
        Filament::setCurrentPanel('admin');
        \Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions', '--no-interaction' => true]);
        Role::firstOrCreate(['name' => 'developer', 'guard_name' => 'web']);
        $this->seed('Modules\System\Database\Seeders\RolesSeeder');
    }

    private function user(string $role, bool $active = true): User
    {
        $u = User::factory()->create(['username' => 'u_' . uniqid(), 'is_active' => $active]);
        $u->assignRole($role);

        return $u;
    }

    public function test_rules_decide_recipients_and_channels(): void
    {
        $dev = $this->user('developer');
        $m = $this->user('manager');
        $e = $this->user('data_entry');
        $this->user('manager', false);                                                 // موقوف

        $ids = fn () => StaffAlerts::users('ViewAny:Inquiry')->pluck('id')->sort()->values()->all();
        $this->assertSame(collect([$dev->id, $m->id])->sort()->values()->all(), $ids());   // الافتراضي: الصلاحية + المطوّر

        $this->actingAs($dev);
        $k = 'e_' . md5('ViewAny:Inquiry');
        Livewire::test(ManageStaffNotifications::class)
            ->set("data.rules.{$k}.who", 'users')->set("data.rules.{$k}.users", [$e->id])->set("data.rules.{$k}.mail", true)
            ->call('save')->assertHasNoErrors();
        $this->assertSame([$e->id], $ids());

        Mail::fake();
        StaffAlerts::send('ViewAny:Inquiry', 'استفسار جديد', 'تجربة', 'https://x.test');
        $this->assertSame(1, \DB::table('notifications')->where('notifiable_id', $e->id)->count());
        Mail::assertQueued(SystemMessage::class, fn ($mail) => $mail->hasTo($e->email));

        Livewire::test(ManageStaffNotifications::class)->set("data.rules.{$k}.who", 'off')->call('save')->assertHasNoErrors();
        $this->assertSame([], $ids());

        Livewire::test(ManageStaffNotifications::class)->set("data.rules.{$k}.who", 'roles')->set("data.rules.{$k}.roles", ['data_entry'])->call('save')->assertHasNoErrors();
        $this->assertSame([$e->id], $ids());
    }
}
