<?php

namespace Modules\Reports\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Reports\Support\Reports;
use Modules\System\Support\Nav;

/**
 * 📊 موديول التقارير (الملف 06: R-1 → R-4)
 * تقرير جديد من أي موديول: Reports::register(MyReport::class) ← php artisan reports:sync ← RolesSeeder
 */
class ReportsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);
        $this->loadViewsFrom($base . '/resources/views', 'reports');
        $this->loadRoutesFrom($base . '/routes/web.php');
        if (is_dir($base . '/database/migrations')) {
            $this->loadMigrationsFrom($base . '/database/migrations');
        }
        if ($this->app->runningInConsole()) {
            $this->commands([\Modules\Reports\Console\ReportsSyncCommand::class]);
        }

        Nav::register('reports', [
            'label' => 'التقارير', 'color' => '#DC2626', 'icon' => 'chart-line-up', 'sort' => 48,
            'desc' => 'المبيعات والربح والمشتريات والمخزون والاستفسارات والبحث — بالفترة والمقارنة والتصدير.',
        ]);

        Reports::register(\Modules\Reports\Reports\FitmentReport::class);
        Reports::register(\Modules\Reports\Reports\SearchReport::class);
        // R-2: محتاجين موديول المشتريات والمخزون
        if (rescue(fn () => \Nwidart\Modules\Facades\Module::isEnabled('Stock'), false, false)) {
            Reports::register(\Modules\Reports\Reports\Stock\SalesReport::class);
            Reports::register(\Modules\Reports\Reports\Stock\PurchasesReport::class);
            Reports::register(\Modules\Reports\Reports\Stock\StockReport::class);   // R-3
        }
        // R-3
        Reports::register(\Modules\Reports\Reports\InquiriesReport::class);
        Reports::register(\Modules\Reports\Reports\EntryReport::class);
        Reports::register(\Modules\Reports\Reports\HelpReport::class);
    }
}
