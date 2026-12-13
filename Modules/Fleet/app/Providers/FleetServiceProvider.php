<?php

namespace Modules\Fleet\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Fleet\Settings\FleetSettings;

/** 🚚 الشركات والأساطيل (L-2 — 01 §30) — مبني ومقفول: الإعدادات ← الشركات والأساطيل ← شغّل */
class FleetServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($base . '/database/migrations');
        $this->loadRoutesFrom($base . '/routes/web.php');

        if (class_exists(\Modules\Content\Support\SiteRoutes::class)) {
            \Modules\Content\Support\SiteRoutes::sitemap(fn () => FleetSettings::on() ? [['loc' => url('fleet'), 'lastmod' => null]] : []);
        }
        // 📊 تقرير الأساطيل (موديول التقارير) — بس لو الموديول شغال
        if (class_exists(\Modules\Reports\Support\Reports::class) && ($this->app->runningInConsole() || FleetSettings::on())) {   // في الترمينال دايمًا عشان reports:sync يعمل صلاحيته
            \Modules\Reports\Support\Reports::register(\Modules\Fleet\Support\FleetReport::class);
        }
        if (method_exists(\Modules\System\Support\Demo::class, 'group')) {
            \Modules\System\Support\Demo::group('fleet', 'الأساطيل: شركتين وعربيات و40 شغلانة و3 طلبات (تجريبي)', fn ($cmd) => \Modules\Fleet\Support\FleetDemo::seed($cmd));
        }
    }
}
