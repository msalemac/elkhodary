<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** W-3: site:admin — حساب المطوّر بباسورد مستخبي */
class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $db = (string) (getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? ''));
        if ((getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? '')) === 'mysql' && ! str_ends_with($db, '_test')) {
            $this->fail("قاعدة الاختبار لازم اسمها يخلص بـ _test — الحالية: {$db}");
        }
        parent::setUp();
    }

    public function test_creates_developer_then_resets_password(): void
    {
        $this->artisan('site:admin --username=boss --name=Boss --email=boss@example.com')
            ->expectsQuestion('الباسورد (مش هيظهر وانت بتكتب)', 'Secret-123')
            ->expectsQuestion('اكتبه تاني', 'Secret-123')
            ->expectsOutputToContain('الحساب جاهز')->assertSuccessful();
        $u = User::where('username', 'boss')->firstOrFail();
        $this->assertTrue($u->isDeveloper());
        $this->assertTrue((bool) $u->is_active);
        $this->assertTrue(Hash::check('Secret-123', $u->password));

        $this->artisan('site:admin --username=boss')                                  // موجود ← تغيير الباسورد
            ->expectsConfirmation('اليوزر "boss" موجود — أغيّر الباسورد وأخليه مطوّر ومفعّل؟', 'yes')
            ->expectsQuestion('الباسورد (مش هيظهر وانت بتكتب)', 'Other-456')
            ->expectsQuestion('اكتبه تاني', 'Other-456')->assertSuccessful();
        $this->assertTrue(Hash::check('Other-456', $u->fresh()->password));
    }

    public function test_rejects_weak_or_mismatched(): void
    {
        $this->artisan('site:admin --username=boss2 --name=B --email=b@example.com')
            ->expectsQuestion('الباسورد (مش هيظهر وانت بتكتب)', 'short')
            ->expectsQuestion('اكتبه تاني', 'short')->assertFailed();
        $this->artisan('site:admin --username=boss2 --name=B --email=b@example.com')
            ->expectsQuestion('الباسورد (مش هيظهر وانت بتكتب)', 'Secret-123')
            ->expectsQuestion('اكتبه تاني', 'Secret-124')->assertFailed();
        $this->assertFalse(User::where('username', 'boss2')->exists());
    }
}
