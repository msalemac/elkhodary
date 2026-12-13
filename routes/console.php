<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| المهام المجدولة
|--------------------------------------------------------------------------
| كلها بتشتغل من سطر cron واحد كل دقيقة (cPanel ← Cron Jobs):
| cd $HOME/elkhodary-dev && TMPDIR=$HOME/tmp $HOME/bin/php artisan schedule:run >> /dev/null 2>&1
| (الإنتاج: نفس السطر بمسار elkhodary)
*/

// نبضة: الـ cron شغال — بتظهر في لوحة التحكم ← حالة النظام
// (CLOSE-1) + ملف — عشان "مسح الكاش" ما يطلّعش إنذار غلط في الصيانة
Schedule::call(function () {
    Cache::forever('system:scheduler_heartbeat', now()->toIso8601String());
    @file_put_contents(storage_path('framework/scheduler-heartbeat'), now()->toIso8601String());
})
    ->everyMinute()
    ->name('system:heartbeat');

// الطابور (database): بيخلّص المهام المستنية كل دقيقة ويقف لوحده
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3 --timeout=45')
    ->everyMinute()
    ->withoutOverlapping(5);

// تنضيف سجل العمليات الأقدم من المدة اللي في config/activitylog.php
Schedule::command('activitylog:clean')->dailyAt('03:30');

// مسح المهام الفاشلة الأقدم من 30 يوم
Schedule::command('queue:prune-failed --hours=720')->dailyAt('03:40');

/*
|--------------------------------------------------------------------------
| بناء الواجهة (npm) — من الـ cron بس (docs/05 #31)
|--------------------------------------------------------------------------
| الترمينال على السيرفر ده محدود بـ ~195MB ذاكرة، فـ npm بيقع فيه.
| الحل: أمر بيعمل "طلب بناء"، والـ scheduler بيشغّل scripts/build-assets.sh
| خلال دقيقة (الـ cron مفيش عليه الحدود). نفس الطريقة شغالة على أي استضافة cPanel.
| لاحقًا: نفس الطلب ممكن يتعمل من زرار في اللوحة (للمطوّر بس).
*/
Artisan::command('assets:build', function () {
    $request = storage_path('app/build-assets.request');
    file_put_contents($request, now()->toIso8601String());

    $this->info('✔ اتعمل طلب بناء الواجهة — هيبدأ خلال دقيقة من الـ cron.');
    $this->line('  المتابعة: tail -f storage/logs/build-assets.log');
    $this->line('  النتيجة:  cat storage/app/build-assets.status   (وكارت "الواجهة" في لوحة التحكم)');
})->purpose('طلب بناء الواجهة (npm) — بيتنفّذ من الـ cron');

Schedule::exec('bash ' . base_path('scripts/build-assets.sh'))
    ->everyMinute()
    ->when(fn () => is_file(storage_path('app/build-assets.request')))
    ->withoutOverlapping(30)
    ->runInBackground()
    ->name('system:build-assets');

/*
|--------------------------------------------------------------------------
| مطوّر من الترمينال — أول تركيب، أو استرجاع لو الدخول اتقفل
|--------------------------------------------------------------------------
|   php artisan app:create-developer you@example.com
| لو الإيميل موجود: بيدّيله دور المطوّر ويفعّله (وتغيير الباسورد اختياري).
| لو مش موجود: بيعمل مستخدم جديد. الباسورد بيتكتب مخفي، ومش بيتسجّل في أي مكان.
*/
Artisan::command('app:create-developer {email}', function (string $email) {
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('الإيميل مش صحيح');

        return 1;
    }

    $role = \Spatie\Permission\Models\Role::firstOrCreate([
        'name' => \Modules\System\Support\Roles::developer(),
        'guard_name' => config('auth.defaults.guard', 'web'),
    ]);

    $user = \App\Models\User::where('email', $email)->first();
    $isNew = ! $user;

    if ($isNew) {
        $name = \Laravel\Prompts\text('الاسم', required: true);
        $username = \Laravel\Prompts\text('اسم المستخدم (اختياري)');
        $user = new \App\Models\User(['email' => $email, 'name' => $name, 'username' => $username ?: null]);
    }

    if ($isNew || \Laravel\Prompts\confirm('تغيير الباسورد؟', default: false)) {
        $password = \Laravel\Prompts\password('الباسورد (8 على الأقل)', required: true,
            validate: fn (string $v) => mb_strlen($v) < 8 ? 'أقل من 8' : null);
        $again = \Laravel\Prompts\password('تأكيد الباسورد', required: true);
        if ($password !== $again) {
            $this->error('الباسورد مش متطابق');

            return 1;
        }
        $user->password = $password;
    }

    $user->is_active = true;
    $user->save();
    $user->assignRole($role);
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    activity('users')->performedOn($user)
        ->withProperties(['via' => 'artisan app:create-developer', 'new' => $isNew])
        ->log(($isNew ? 'إضافة مطوّر من الترمينال: ' : 'تفعيل مطوّر من الترمينال: ') . $user->name);

    $this->info(($isNew ? '✔ اتعمل' : '✔ اتفعّل') . " — {$user->email} (مطوّر)");

    return 0;
})->purpose('إنشاء/استرجاع مستخدم مطوّر (root)');
