<?php

namespace Modules\Content\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Content\Support\Menus;

/**
 * موديول المحتوى — متسجّل في Modules/Content/module.json.
 * لو الموديول اتقفل: الصفحات والقوائم والتحويلات بتختفي، والموقع بيرجع للروابط الافتراضية.
 */
class ContentServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);

        $this->loadMigrationsFrom($base . '/database/migrations');

        // sitemap + الـ fallback (Laravel بيخلّي الـ fallback آخر Route دايمًا)
        $this->loadRoutesFrom($base . '/routes/web.php');

        // القوائم لكل views الموقع ($menus)
        View::composer(['layouts.site', 'site.*', 'errors.*'], fn ($view) => $view->with('menus', Menus::all()));
    }
}
