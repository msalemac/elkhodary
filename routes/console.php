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
Schedule::call(fn () => Cache::forever('system:scheduler_heartbeat', now()->toIso8601String()))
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
