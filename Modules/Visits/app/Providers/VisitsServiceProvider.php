<?php

namespace Modules\Visits\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Catalog\Models\Customer;
use Modules\Visits\Models\CustomerCar;

/** 🚗 سجل العربية والزيارات (V-1 — 01 §19) — مبني ومقفول: الإعدادات ← سجل العربية والزيارات ← شغّل */
class VisitsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($base . '/database/migrations');
        $this->loadRoutesFrom($base . '/routes/web.php');
        $this->loadViewsFrom($base . '/resources/views', 'visits');

        // العميل ← عربياته (من غير ما نلمس موديول الكتالوج)
        Customer::resolveRelationUsing('cars', fn (Customer $c) => $c->hasMany(CustomerCar::class));

        // 📊 تقرير الزيارات (V-2) — في الترمينال دايمًا عشان reports:sync يعمل صلاحيته
        if (class_exists(\Modules\Reports\Support\Reports::class) && ($this->app->runningInConsole() || \Modules\Visits\Settings\VisitsSettings::on())) {
            \Modules\Reports\Support\Reports::register(\Modules\Visits\Support\VisitsReport::class);
        }

        // 🧪 بيانات تجريبية
        if (method_exists(\Modules\System\Support\Demo::class, 'group')) {
            \Modules\System\Support\Demo::group('visits', 'سجل العربية: 4 عربيات و6 زيارات بقراءات Hunter (تجريبي)', fn ($cmd) => \Modules\Visits\Support\VisitsDemo::seed($cmd));
        }
    }
}
