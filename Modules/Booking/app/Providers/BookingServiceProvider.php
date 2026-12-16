<?php

namespace Modules\Booking\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Booking\Settings\BookingSettings;

/** 📅 الحجز أونلاين (B-1) — مبني ومقفول: الإعدادات ← الحجز أونلاين ← شغّل */
class BookingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($base . '/database/migrations');
        $this->loadRoutesFrom($base . '/routes/web.php');
        $this->loadViewsFrom($base . '/resources/views', 'booking');

        if (class_exists(\Modules\Content\Support\SiteRoutes::class)) {
            \Modules\Content\Support\SiteRoutes::sitemap(fn () => BookingSettings::on() ? [['loc' => url('booking'), 'lastmod' => null]] : []);
        }
        if (method_exists(\Modules\System\Support\Demo::class, 'group')) {
            \Modules\System\Support\Demo::group('booking', 'الحجز: 8 طلبات حجز بحالات مختلفة (تجريبي)', fn ($cmd) => \Modules\Booking\Support\BookingDemo::seed($cmd));
        }
    }
}
