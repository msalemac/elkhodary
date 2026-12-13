<?php

namespace Modules\TradeIn\Providers;

use Illuminate\Support\ServiceProvider;

/** ♻️ بيع طقمك القديم (L-1 — 01 §30) — مبني ومقفول: الإعدادات ← بيع طقمك القديم ← شغّل */
class TradeInServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($base . '/database/migrations');
        $this->loadRoutesFrom($base . '/routes/web.php');

        // خريطة الموقع: بس لو شغال
        if (class_exists(\Modules\Content\Support\SiteRoutes::class)) {
            \Modules\Content\Support\SiteRoutes::sitemap(fn () => \Modules\TradeIn\Settings\TradeInSettings::on() ? [['loc' => url('sell-your-set'), 'lastmod' => null]] : []);
        }
        // 🧪 بيانات تجريبية
        if (method_exists(\Modules\System\Support\Demo::class, 'group')) {
            \Modules\System\Support\Demo::group('trade_in', 'بيع طقمك القديم: 5 طلبات (تجريبي)', fn ($cmd) => \Modules\TradeIn\Support\TradeInDemo::seed($cmd));
        }
    }
}
