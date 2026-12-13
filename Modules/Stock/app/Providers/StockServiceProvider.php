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
                \Modules\Stock\Console\ExpireReservationsCommand::class,   // P-5
                \Modules\Stock\Console\LowStockAlertCommand::class,   // P-6
            ]);
        }
        // ⏱ الحجوزات اللي مدتها خلصت ← تتفك (P-5)
        $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function (\Illuminate\Console\Scheduling\Schedule $schedule) {
            $schedule->command('stock:expire-reservations')->everyTenMinutes()->withoutOverlapping();
            $schedule->command('stock:low-alert')->dailyAt('10:05')->withoutOverlapping();   // P-6
        });
        // 💳 زرار "بطاقة الصنف" في صفحة تعديل الصنف (P-4)
        if (class_exists(\Modules\Catalog\Filament\Resources\Items\Pages\EditItem::class)) {
            \Filament\Support\Facades\FilamentView::registerRenderHook(\Filament\View\PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE,
                fn () => view('stock::partials.item-card-link'), scopes: \Modules\Catalog\Filament\Resources\Items\Pages\EditItem::class);
        }
        // رقم "قلة مخزون" في لوحة البداية (P-6)
        Nav::stat('purchasing', fn () => \Modules\Stock\Filament\Resources\StockBalances\StockBalanceResource::canViewAny()
            ? ['label' => 'قلة مخزون', 'value' => \Modules\Stock\Filament\Resources\StockBalances\StockBalanceResource::lowCount(), 'color' => 'danger',
                'url' => \Modules\Stock\Filament\Resources\StockBalances\StockBalanceResource::getUrl('index')]
            : null);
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
        Demo::group('prices', 'أسعار البيع للأصناف المرحّلة', fn ($cmd) => \Modules\Stock\Support\Demo\StockDemo::prices($cmd));
        Demo::group('sales', 'المبيعات (25) + مرتجعات (3) + حجوزات (4)', fn ($cmd) => \Modules\Stock\Support\Demo\StockDemo::sales($cmd));
    }
}
