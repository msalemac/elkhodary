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
