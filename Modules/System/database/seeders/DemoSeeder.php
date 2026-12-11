<?php

namespace Modules\System\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\System\Settings\ContactSettings;
use Modules\System\Support\Demo;
use Modules\System\Support\Roles;

/** بيانات تجريبية: النظام (بيتشغّل من demo:seed — ما تشغّلوش لوحده) */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // مستخدمين للتجربة: موقوفين وبباسوردات عشوائية (فعّلهم وغيّر الباسورد لو عاوز تجرّب بيهم)
        foreach ([
            ['demo.manager@example.com', 'مدير تجريبي', 'مدير_تجريبي', Roles::MANAGER],
            ['demo.entry@example.com', 'مُدخل بيانات تجريبي', 'مدخل_تجريبي', Roles::DATA_ENTRY],
        ] as [$email, $name, $username, $role]) {
            if (! User::where('email', $email)->exists()) {
                $user = Demo::create(User::class, [
                    'name' => $name, 'username' => $username, 'email' => $email,
                    'password' => Str::password(20), 'is_active' => false,
                ]);
                rescue(fn () => $user->assignRole($role), report: false);
            }
        }

        // الإعدادات: بتتملي بس لو فاضية
        Demo::setting(ContactSettings::class, 'map_url', 'https://maps.google.com/?q=' . rawurlencode('الإسماعيلية شارع الغابة'));
        Demo::setting(ContactSettings::class, 'hours_note', 'المواعيد بتتغيّر في رمضان والأعياد');
    }
}
