<?php

namespace Modules\Catalog\Providers;

use Illuminate\Support\ServiceProvider;

/** موديول الكتالوج — متسجّل في Modules/Catalog/module.json */
class CatalogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($base . '/database/migrations');
        $this->loadViewsFrom($base . '/resources/views', 'catalog');   // view('catalog::…')
    }
}
