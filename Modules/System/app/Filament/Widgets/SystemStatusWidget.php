<?php

namespace Modules\System\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SystemStatusWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('PHP', PHP_VERSION),
            Stat::make('Laravel', app()->version()),
            Stat::make('البيئة', app()->environment()),
        ];
    }
}