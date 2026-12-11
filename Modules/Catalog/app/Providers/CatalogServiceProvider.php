<?php

namespace Modules\Catalog\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Catalog\Filament\Resources\Brands\BrandResource;
use Modules\Catalog\Filament\Resources\CatalogAttributes\CatalogAttributeResource;
use Modules\Catalog\Filament\Resources\Categories\CategoryResource;
use Modules\Catalog\Filament\Resources\Conditions\ConditionResource;
use Modules\Catalog\Filament\Resources\Items\ItemResource;
use Modules\Catalog\Filament\Resources\StorageLocations\StorageLocationResource;
use Modules\Catalog\Models\Attribute;
use Modules\Catalog\Models\Brand;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Condition;
use Modules\Catalog\Models\Item;
use Modules\Catalog\Models\StorageLocation;
use Modules\System\Support\Nav;

/** موديول الكتالوج — متسجّل في Modules/Catalog/module.json */
class CatalogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($base . '/database/migrations');
        $this->loadViewsFrom($base . '/resources/views', 'catalog');   // view('catalog::…')

        $this->registerDashboard();
    }

    /** 🏠 لوحة البداية: زرار "صنف جديد" + أرقام الأصناف + خطوات إعداد الكتالوج (STEP 12a) */
    private function registerDashboard(): void
    {
        Nav::action(fn () => ItemResource::canCreate()
            ? ['label' => 'صنف جديد', 'url' => ItemResource::getUrl('create'), 'icon' => 'plus-circle', 'group' => 'items']
            : null);

        $list = fn (string $tab) => ItemResource::getUrl('index', ['tab' => $tab]);

        Nav::stat('items', fn () => ['label' => 'أصناف منشورة', 'value' => Item::where('status', 'available')->count(), 'url' => ItemResource::getUrl()]);
        Nav::stat('items', fn () => Item::userCanPublish()
            ? ['label' => 'مستنية مراجعتك', 'value' => Item::where('status', 'in_review')->count(), 'url' => $list('review')]
            : ['label' => 'راجعة ليك للتعديل', 'value' => Item::where('status', 'returned')->where('created_by', auth()->id())->count(), 'url' => $list('returned')]);
        Nav::stat('items', fn () => ['label' => 'مسودات', 'value' => Item::where('status', 'draft')->count(), 'url' => ItemResource::getUrl()]);

        Nav::step('catalog', 'الأقسام', fn () => Category::query()->exists(), fn () => CategoryResource::getUrl());
        Nav::step('catalog', 'الخصائص', fn () => Attribute::query()->exists(), fn () => CatalogAttributeResource::getUrl());
        Nav::step('catalog', 'الماركات', fn () => Brand::query()->exists(), fn () => BrandResource::getUrl());
        Nav::step('catalog', 'الحالات', fn () => Condition::query()->exists(), fn () => ConditionResource::getUrl());
        Nav::step('catalog', 'أماكن التخزين', fn () => StorageLocation::query()->exists(), fn () => StorageLocationResource::getUrl());
    }
}
