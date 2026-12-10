<?php

namespace Modules\System\Filament\Widgets;

use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * حالة النظام — أول جزء من "صحة النظام":
 * PHP و Laravel · البيئة و Debug · هل الـ cron شغال · الطابور
 */
class SystemStatusWidget extends StatsOverviewWidget
{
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
        ];
    }
}
