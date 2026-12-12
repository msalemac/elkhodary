<?php

namespace Modules\Content\Support;

use Closure;
use Illuminate\Http\Request;

/**
 * 🧭 روابط الموقع الديناميكية (STEP 16) — أي موديول يسجّل "حلّال" للروابط اللي مالهاش Route:
 *   SiteRoutes::register(fn (Request $request, array $segments) => … ?? null, priority: 10);
 * الترتيب في SiteFallbackController: تحويل متسجّل ← الحلّالين (بالأولوية) ← صفحة ثابتة ← 404.
 * كده مفيش catch-all route يخبط في livewire / robots / sitemap.
 */
final class SiteRoutes
{
    /** @var array<int, array{0:int,1:Closure}> */
    private static array $resolvers = [];

    /** @var Closure[] كل واحد بيرجّع [['loc' => …, 'lastmod' => …], …] */
    private static array $sitemaps = [];

    /** روابط زيادة لـ /sitemap.xml (الأقسام والأصناف من الكتالوج) */
    public static function sitemap(Closure $provider): void
    {
        self::$sitemaps[] = $provider;
    }

    public static function sitemapUrls(): array
    {
        $urls = [];
        foreach (self::$sitemaps as $provider) {
            $urls = array_merge($urls, (array) rescue($provider, [], true));
        }

        return $urls;
    }

    public static function register(Closure $resolver, int $priority = 10): void
    {
        self::$resolvers[] = [$priority, $resolver];
        usort(self::$resolvers, fn ($a, $b) => $a[0] <=> $b[0]);
    }

    /** أول حلّال يرجّع رد (Response / View / Redirect) بيكسب */
    public static function resolve(Request $request): mixed
    {
        $segments = array_values(array_filter(array_map('rawurldecode', explode('/', trim($request->path(), '/'))), 'strlen'));
        if (! $segments) {
            return null;
        }
        foreach (self::$resolvers as [, $resolver]) {
            $response = $resolver($request, $segments);
            if ($response !== null) {
                return $response;
            }
        }

        return null;
    }
}
