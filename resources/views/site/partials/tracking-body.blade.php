@if (app()->isProduction() && $site['seo']?->gtm_id && preg_match('/^GTM-[A-Z0-9]+$/', $site['seo']->gtm_id))
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $site['seo']->gtm_id }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif
