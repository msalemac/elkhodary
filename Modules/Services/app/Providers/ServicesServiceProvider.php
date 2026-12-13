<?php

namespace Modules\Services\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\System\Support\Nav;

/**
 * 🔧 موديول الخدمات والمحتوى (المرحلة 6 — الملف 06: S-1 → S-5) — متسجّل في Modules/Services/module.json
 */
class ServicesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $base = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($base . '/database/migrations');
        $this->loadViewsFrom($base . '/resources/views', 'services');   // view('services::…')
        $this->loadRoutesFrom($base . '/routes/web.php');                  // S-2: /services …

        Nav::register('services', [
            'label' => 'الخدمات والمحتوى', 'color' => '#0EA5E9', 'icon' => 'wrench', 'sort' => 45,
            'desc' => 'الخدمات واختياراتها، فريق العمل، الأسئلة الشائعة، جنوط ركّبناها.',
        ]);
        Nav::stat('services', fn () => \Modules\Services\Filament\Resources\Services\ServiceResource::canViewAny()
            ? ['label' => 'خدمة ظاهرة', 'value' => \Modules\Services\Models\Service::query()->visible()->count(), 'color' => 'info',
                'url' => \Modules\Services\Filament\Resources\Services\ServiceResource::getUrl('index')]
            : null);
        // خريطة الموقع (S-2)
        \Modules\Content\Support\SiteRoutes::sitemap(fn () => array_merge(
            [['loc' => url('services'), 'lastmod' => null]],
            \Modules\Services\Models\Service::query()->visible()->orderBy('sort_order')->get(['slug', 'updated_at'])
                ->map(fn ($s) => ['loc' => $s->url(), 'lastmod' => $s->updated_at?->toAtomString()])->all(),
        ));
        // 🧪 البيانات التجريبية
        if (method_exists(\Modules\System\Support\Demo::class, 'group')) {
            \Modules\System\Support\Demo::group('services', 'بلوكات تجريبية لـ 4 خدمات', fn ($cmd) => \Modules\Services\Support\ServicesDemo::blocks($cmd));
        }
    }
}
