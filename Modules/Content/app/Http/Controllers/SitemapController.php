<?php

namespace Modules\Content\Http\Controllers;

use Modules\Content\Models\Page;
use Modules\Content\Support\SiteRoutes;

/** /sitemap.xml — الرئيسية + الصفحات المنشورة + اللي الموديولات بتسجّله (SiteRoutes::sitemap: الأقسام والأصناف) */
class SitemapController
{
    public function __invoke()
    {
        $urls = [['loc' => route('home'), 'lastmod' => null]];

        Page::published()->where('is_protected', false)->orderBy('id')   // F-83: الخاصة مش لجوجل
            ->get(['slug', 'updated_at'])
            ->each(function (Page $page) use (&$urls) {
                $urls[] = ['loc' => $page->url(), 'lastmod' => $page->updated_at?->toAtomString()];
            });
        $urls = array_merge($urls, SiteRoutes::sitemapUrls());

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>' . e($u['loc']) . '</loc>'
                . ($u['lastmod'] ? '<lastmod>' . $u['lastmod'] . '</lastmod>' : '') . "</url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
