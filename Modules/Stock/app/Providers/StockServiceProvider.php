<?php

namespace Modules\Stock\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\System\Support\Demo;
use Modules\System\Support\Nav;

/**
 * 📦 موديول المشتريات والمخزون (المرحلة 3 — الملف 06: P-1 → P-6) — متسجّل في Modules/Stock/module.json
 * سري بالكامل: التكلفة والتاجر ما بيوصلوش للموقع العام أبدًا.
 */
class StockServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($base . '/database/migrations');
        $this->loadViewsFrom($base . '/resources/views', 'stock');   // view('stock::…')

        // مجموعة "المشتريات" بقت "المشتريات والمخزون" (التجار · الفواتير · البيع · الرصيد)
        Nav::register('purchasing', [
            'label' => 'المشتريات والمخزون', 'icon' => 'truck',
            'desc' => 'التجار وفواتير الشراء والبيع والحجز والرصيد والجرد — سري.',
        ]);

        if ($this->app->runningInConsole()) {
            $this->commands([
                \Modules\Stock\Console\StockRebuildCommand::class, \Modules\Stock\Console\StockSelftestCommand::class,   // P-3
            ]);
        }
        $this->registerDemo();
    }

    private function registerDemo(): void
    {
        if (! method_exists(Demo::class, 'group')) {
            return;
        }
        Demo::group('suppliers', 'التجار (6)', fn ($cmd) => \Modules\Stock\Support\Demo\StockDemo::suppliers($cmd));
        Demo::group('purchases', 'فواتير الشراء (8 مسودة)', fn ($cmd) => \Modules\Stock\Support\Demo\StockDemo::purchases($cmd));
        Demo::group('posting', 'ترحيل 6 من فواتير الشراء التجريبية', fn ($cmd) => \Modules\Stock\Support\Demo\StockDemo::posting($cmd));
    }
}
