<?php

namespace Modules\System\Console;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Modules\System\Support\Roles;
use Spatie\Permission\Models\Role;

/**
 * W-3: حساب المطوّر (المدير الأول) من الترمينال — الباسورد بيتكتب مستخبي ومش بيعدّي على أي شاشة.
 *   php artisan site:admin
 *   php artisan site:admin --username=mohamed --name="محمد" --email=me@example.com   (الباسورد بيتسأل برضه)
 * لو اليوزر موجود: بيعرض يغيّر الباسورد ويرجّعه مطوّر ومفعّل.
 */
class CreateAdminCommand extends Command
{
    protected $signature = 'site:admin {--username=} {--name=} {--email=}';

    protected $description = 'إنشاء حساب المطوّر (أو تغيير باسورده) — الباسورد بيتكتب في الترمينال بس';

    public function handle(): int
    {
        $username = trim((string) ($this->option('username') ?: $this->ask('اليوزر (اللي هتدخل بيه)')));
        if (! preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $this->error('اليوزر: 3–50 حرف إنجليزي أو أرقام أو . _ -');

            return self::FAILURE;
        }
        $user = User::query()->where('username', $username)->first();
        if ($user && ! $this->confirm("اليوزر \"{$username}\" موجود — أغيّر الباسورد وأخليه مطوّر ومفعّل؟", false)) {
            $this->line('ولا حاجة اتغيّرت.');

            return self::SUCCESS;
        }
        $data = ['username' => $username];
        if (! $user) {
            $data['name'] = trim((string) ($this->option('name') ?: $this->ask('الاسم', $username)));
            $data['email'] = trim((string) ($this->option('email') ?: $this->ask('الإيميل')));
        }
        $data['password'] = (string) $this->secret('الباسورد (مش هيظهر وانت بتكتب)');
        $data['password_confirmation'] = (string) $this->secret('اكتبه تاني');

        $v = Validator::make($data, array_filter([
            'name' => $user ? null : ['required', 'max:100'],
            'email' => $user ? null : ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]), ['password.confirmed' => 'الباسورد والتأكيد مش زي بعض.']);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        if (! Role::query()->where('name', Roles::developer())->exists()) {   // موقع جديد: الأدوار لسه ما اتعملتش
            Role::findOrCreate(Roles::developer(), 'web');
            rescue(fn () => Artisan::call('db:seed', ['--class' => 'Modules\System\Database\Seeders\RolesSeeder', '--force' => true]), null, false);
        }
        $user ??= new User(['username' => $username, 'name' => $data['name'], 'email' => $data['email']]);
        $user->forceFill(['password' => Hash::make($data['password']), 'is_active' => true])->save();
        if ($user->hasTwoFactor() && $this->confirm('الحساب عليه تحقق بخطوتين (2FA) — ألغيه؟ (لو الموبايل ضاع)', false)) {   // A-1
            $user->resetTwoFactor();
            $this->line('  ✔ التحقق بخطوتين اتلغى — فعّله تاني من "حسابي"');
        }
        $user->syncRoles(array_unique(array_merge($user->getRoleNames()->all(), [Roles::developer()])));

        $this->info("✔ الحساب جاهز: {$username} (مطوّر)");
        $this->line('ادخل من: ' . rtrim((string) config('app.url'), '/') . '/' . trim((string) filament()->getPanel('admin')->getPath(), '/'));

        return self::SUCCESS;
    }
}
