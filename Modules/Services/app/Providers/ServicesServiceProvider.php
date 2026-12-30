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
        if ($this->app->runningInConsole()) {
            $this->commands([\Modules\Services\Console\EnglishLinksCommand::class]);   // F-82
        }
        $base = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($base . '/database/migrations');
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
            // F-82: صفحات أقسام الخدمات (اللي فيها خدمات ظاهرة)
            \Modules\Services\Models\ServiceCategory::query()->where('is_visible', true)->whereHas('services', fn ($q) => $q->where('is_visible', true))
                ->orderBy('sort_order')->get(['slug', 'updated_at'])->map(fn ($c) => ['loc' => $c->url(), 'lastmod' => $c->updated_at?->toAtomString()])->all(),
            \Modules\Services\Models\Service::query()->visible()->orderBy('sort_order')->get(['slug', 'updated_at'])
                ->map(fn ($s) => ['loc' => $s->url(), 'lastmod' => $s->updated_at?->toAtomString()])->all(),
            \Modules\Services\Models\Faq::query()->where('is_published', true)->exists() ? [['loc' => url('faq'), 'lastmod' => null]] : [],
            \Modules\Services\Models\InstalledJob::query()->where('is_visible', true)->where('consent', true)->exists() ? [['loc' => url('our-work'), 'lastmod' => null]] : [],
            \Modules\Services\Models\InstalledJob::query()->visible()->get(['id', 'updated_at'])->map(fn ($j) => ['loc' => $j->url(), 'lastmod' => $j->updated_at?->toAtomString()])->all(),   // FIX-132
        ));
        // 🧪 البيانات التجريبية
        if (method_exists(\Modules\System\Support\Demo::class, 'group')) {
            \Modules\System\Support\Demo::group('services', 'بلوكات تجريبية لـ 4 خدمات', fn ($cmd) => \Modules\Services\Support\ServicesDemo::blocks($cmd));
            \Modules\System\Support\Demo::group('team', 'فريق العمل (4 تجريبي)', fn ($cmd) => \Modules\Services\Support\ServicesDemo::team($cmd));
            \Modules\System\Support\Demo::group('faq', 'أسئلة منشورة مرتبطة (تجريبي)', fn ($cmd) => \Modules\Services\Support\ServicesDemo::faq($cmd));
            \Modules\System\Support\Demo::group('gallery', 'شغل ركّبناه (6 تجريبي)', fn ($cmd) => \Modules\Services\Support\ServicesDemo::gallery($cmd));
        }
        // 🧱 بلوكات إضافية (S-3): أرقام · فريق · دفع · خريطة
        \Modules\Services\Support\ExtraBlocks::register();
    }
}
