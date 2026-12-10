<?php

namespace Modules\System\Filament\Widgets;

use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * حالة النظام — أول جزء من "صحة النظام":
 * PHP و Laravel · البيئة و Debug · هل الـ cron شغال · الطابور · آخر بناء للواجهة
 */
class SystemStatusWidget extends StatsOverviewWidget
{
    // بيظهر بس لأصحاب صلاحية View:SystemStatusWidget (المطوّر والمدير افتراضيًا)
    use HasWidgetShield;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $beat = Cache::get('system:scheduler_heartbeat');
        $lastRun = $beat ? Carbon::parse($beat) : null;
        $cronOk = $lastRun && $lastRun->gt(now()->subMinutes(3));

        $pending = DB::table('jobs')->count();
        $failed = DB::table('failed_jobs')->count();

        $debugOn = (bool) config('app.debug');
        $debugDanger = $debugOn && app()->isProduction();

        [$buildValue, $buildDesc, $buildColor] = $this->assetsBuild();

        return [
            Stat::make('PHP', PHP_VERSION)
                ->description('Laravel ' . app()->version()),

            Stat::make('البيئة', app()->environment())
                ->description($debugOn ? 'Debug: شغال' : 'Debug: مقفول')
                ->color($debugDanger ? 'danger' : 'gray'),

            Stat::make('المهام المجدولة (cron)', $lastRun ? $lastRun->format('H:i') : 'ما اشتغلتش')
                ->description($cronOk ? 'شغالة ✓' : 'متوقفة — راجع سطر الـ cron')
                ->color($cronOk ? 'success' : 'danger'),

            Stat::make('الطابور', $pending . ' مستنية')
                ->description($failed . ' فاشلة')
                ->color($failed > 0 ? 'warning' : 'success'),

            Stat::make('الواجهة (build)', $buildValue)
                ->description($buildDesc)
                ->color($buildColor),
        ];
    }

    /** آخر بناء للواجهة — من scripts/build-assets.sh (docs/05 #31) */
    protected function assetsBuild(): array
    {
        if (is_file(storage_path('app/build-assets.request'))) {
            return ['في الانتظار', 'هيبدأ من الـ cron خلال دقيقة', 'warning'];
        }

        $file = storage_path('app/build-assets.status');
        if (! is_file($file)) {
            return [is_dir(public_path('build')) ? 'موجودة' : 'ما اتبنتش', 'php artisan assets:build', 'gray'];
        }

        [$state, $at] = array_pad(explode('|', trim((string) file_get_contents($file))), 2, null);
        $when = $at ? Carbon::parse($at)->format('Y-m-d H:i') : '';

        return $state === 'ok'
            ? ['تمام ✓', $when, 'success']
            : ['فشل', $when . ' — storage/logs/build-assets.log', 'danger'];
    }
}
