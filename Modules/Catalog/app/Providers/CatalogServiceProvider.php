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
use Modules\Catalog\Filament\Pages\QuickAddItem;
use Modules\Catalog\Support\CatalogRoutes;
use Modules\Catalog\Support\NotifyMatcher;
use Modules\Catalog\Support\ReviewNotifier;
use Modules\Catalog\Filament\Resources\Inquiries\InquiryResource;
use Modules\Catalog\Filament\Resources\NotifyRequests\NotifyRequestResource;
use Modules\Catalog\Models\Inquiry;
use Modules\Catalog\Models\NotifyRequest;
use Illuminate\Support\Facades\Route;
use Modules\System\Support\Nav;
use Modules\System\Support\Tour;

/** موديول الكتالوج — متسجّل في Modules/Catalog/module.json */
class CatalogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($base . '/database/migrations');
        $this->loadViewsFrom($base . '/resources/views', 'catalog');   // view('catalog::…')

        if ($this->app->runningInConsole()) {
            $this->commands([\Modules\Catalog\Console\PurgeContactsCommand::class,   // STEP 21
                \Modules\Catalog\Console\FitmentImportCommand::class, \Modules\Catalog\Console\FitmentRestoreCommand::class,   // STEP 23
                \Modules\Catalog\Console\FitmentCheckUpdateCommand::class,   // STEP 24
                \Modules\Catalog\Console\MediaToPublicCommand::class]);   // FIX-86
        }
        $this->registerDashboard();
        $this->registerTour();
        $this->registerCustomers($base);
        // 🚗 اختار لعربيتك (STEP 23): مجموعة في اللوحة
        Nav::register('fitment', [
            'label' => 'اختار لعربيتك', 'color' => '#0EA5E9', 'icon' => 'steering-wheel', 'sort' => 16,
            'desc' => 'بيانات العربيات (الماركات والموديلات والمقاسات) اللي بتشغّل "اختار لعربيتك".',
        ]);
        // 🔔 فحص أسبوعي لتحديثات بيانات العربيات (STEP 24) — من سطر schedule:run الموجود
        $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function (\Illuminate\Console\Scheduling\Schedule $schedule) {
            $schedule->command('fitment:check-update')->weeklyOn(0, '04:00')->withoutOverlapping();
            // FIX-44: طلب التحديث من زرار اللوحة ← بيتنفّذ هنا (CLI من غير حد وقت المتصفح) خلال دقيقة
            $schedule->command('fitment:import-ankusi --queued')->everyMinute()->withoutOverlapping(30)
                ->when(fn () => filled(rescue(fn () => app(\Modules\Catalog\Settings\FitmentSettings::class)->import_requested, null, false)));
        });
        Nav::stat('fitment', fn () => \Modules\Catalog\Filament\Resources\FitmentWatches\FitmentWatchResource::canViewAny()
            ? ['label' => 'موديل ناقص (تغطية مصر)', 'value' => (fn ($c) => $c['partial'] + $c['missing'])(\Modules\Catalog\Support\Fitment\Coverage::summary(cached: true)), 'color' => 'warning',
                'url' => \Modules\Catalog\Filament\Resources\FitmentWatches\FitmentWatchResource::getUrl('index')]
            : null);
        Nav::stat('fitment', fn () => \Modules\Catalog\Filament\Resources\Cars\CarResource::canViewAny()
            ? ['label' => 'عربية', 'value' => \Modules\Catalog\Models\Car::count(), 'color' => 'info', 'url' => \Modules\Catalog\Filament\Resources\Cars\CarResource::getUrl('index')]
            : null);

        // 🧪 مجموعات البيانات التجريبية (CLOSE-2+) — php artisan demo:seed --only=<الاسم> · --list
        if (class_exists(\Modules\System\Support\Demo::class) && method_exists(\Modules\System\Support\Demo::class, 'group')) {
            \Modules\System\Support\Demo::group('search', 'البحث (200 موقع + 300 اختار لعربيتك)', fn ($cmd) => \Modules\Catalog\Support\Demo\SearchDemo::seed($cmd));
            \Modules\System\Support\Demo::group('items', 'أصناف تجريبية (جنوط 13 → 17 · كاوتش · إكسسوارات) — لوحدها', fn ($cmd) => app(\Modules\Catalog\Database\Seeders\DemoSeeder::class)->extraItems($cmd));   // F-87
            \Modules\System\Support\Demo::group('offers', 'العروض والخصومات (4: قسم · ماركة · أصناف · منتهي)', fn ($cmd) => \Modules\Catalog\Support\Demo\OffersDemo::seed($cmd));   // D-4
            \Modules\System\Support\Demo::group('inquiries', 'الاستفسارات (40) + ضغطات واتساب (60)', fn ($cmd) => \Modules\Catalog\Support\Demo\InquiriesDemo::seed($cmd));
        }

        // 🔔 إشعارات المراجعة (STEP 13): مستني مراجعة · رجع بملاحظة · اتنشر
        Item::saved(fn (Item $item) => ReviewNotifier::handle($item));
        // 🔔 طلبات "بلّغني" (STEP 18): صنف اتنشر ← يطابق مين؟
        Item::saved(fn (Item $item) => NotifyMatcher::handle($item));

        // 🧭 روابط الموقع (STEP 16/17): /{قسم}/{فرعي}… ← صفحة القسم · /{جذر}/{صنف} ← صفحة الصنف
        if (class_exists(\Modules\Content\Support\SiteRoutes::class)) {
            \Modules\Content\Support\SiteRoutes::register(fn ($request, array $segments) => CatalogRoutes::resolve($request, $segments), 10);
            \Modules\Content\Support\SiteRoutes::sitemap(fn () => CatalogRoutes::sitemap());
        }
    }

    /** 👥 العملاء (STEP 18): البحث والفورمات في الموقع + مجموعة "العملاء" في اللوحة */
    private function registerCustomers(string $base): void
    {
        if (! $this->app->routesAreCached()) {
            Route::group([], $base . '/routes/web.php');
        }

        Nav::register('customers', [
            'label' => 'العملاء', 'color' => '#2563EB', 'icon' => 'users-three', 'sort' => 15,
            'desc' => 'الاستفسارات وطلبات "بلّغني لما ييجي" والعملاء.',
        ]);
        Nav::stat('customers', fn () => InquiryResource::canViewAny()
            ? ['label' => 'استفسارات جديدة', 'value' => Inquiry::where('status', 'new')->count(), 'color' => 'danger', 'url' => InquiryResource::getUrl('index')]
            : null);
        Nav::stat('customers', fn () => NotifyRequestResource::canViewAny()
            ? ['label' => 'وصل مطابق لطلب', 'value' => NotifyRequest::where('status', 'matched')->count(), 'color' => 'warning', 'url' => NotifyRequestResource::getUrl('index')]
            : null);
    }

    /** 🧭 خطوات الجولة الخاصة بالمعرض */
    private function registerTour(): void
    {
        $tab = fn (string $tab) => fn () => ItemResource::canViewAny() ? ItemResource::getUrl('index', ['tab' => $tab]) : null;

        Tour::step('tour.items.list', fn () => ItemResource::canViewAny() ? ItemResource::getUrl() : null, null, 20);
        Tour::step('tour.items.add', fn () => ItemResource::canCreate() ? ItemResource::getUrl('create') : null, null, 30);
        Tour::step('tour.items.quick', fn () => QuickAddItem::canAccess() ? QuickAddItem::getUrl() : null, ['data_entry', 'manager'], 40);
        Tour::step('tour.items.review', fn () => Item::userCanPublish() ? $tab('review')() : null, ['manager'], 50);
        Tour::step('tour.items.returned', $tab('returned'), ['data_entry'], 55);
        Tour::step('tour.catalog.setup', fn () => CategoryResource::canViewAny() ? CategoryResource::getUrl() : null, ['manager'], 60);
    }

    /** 🏠 لوحة البداية: زرار "صنف جديد" + أرقام الأصناف + خطوات إعداد الكتالوج (STEP 12a) */
    private function registerDashboard(): void
    {
        Nav::action(fn () => ItemResource::canCreate()
            ? ['label' => 'صنف جديد', 'url' => ItemResource::getUrl('create'), 'icon' => 'plus-circle', 'group' => 'gallery']
            : null);

        $list = fn (string $tab) => ItemResource::getUrl('index', ['tab' => $tab]);

        Nav::stat('gallery', fn () => ['label' => 'أصناف منشورة', 'value' => Item::where('status', 'available')->count(), 'url' => ItemResource::getUrl()]);
        Nav::stat('gallery', fn () => Item::userCanPublish()
            ? ['label' => 'مستنية مراجعتك', 'value' => Item::where('status', 'in_review')->count(), 'url' => $list('review')]
            : ['label' => 'راجعة ليك للتعديل', 'value' => Item::where('status', 'returned')->where('created_by', auth()->id())->count(), 'url' => $list('returned')]);
        Nav::stat('gallery', fn () => ['label' => 'مسودات', 'value' => Item::where('status', 'draft')->count(), 'url' => ItemResource::getUrl()]);

        Nav::step('gallery', 'الأقسام', fn () => Category::query()->exists(), fn () => CategoryResource::getUrl());
        Nav::step('gallery', 'الخصائص', fn () => Attribute::query()->exists(), fn () => CatalogAttributeResource::getUrl());
        Nav::step('gallery', 'الماركات', fn () => Brand::query()->exists(), fn () => BrandResource::getUrl());
        Nav::step('gallery', 'الحالات', fn () => Condition::query()->exists(), fn () => ConditionResource::getUrl());
        Nav::step('gallery', 'أماكن التخزين', fn () => StorageLocation::query()->exists(), fn () => StorageLocationResource::getUrl());
    }
}
