<?php

namespace Modules\Content\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Content\Models\Page;
use Modules\Content\Models\Redirect;
use Modules\Content\Support\SiteRoutes;

/**
 * أي رابط مالوش Route: تحويل (لو متسجّل) ← روابط الموديولات (SiteRoutes: الأقسام والأصناف) ← صفحة ثابتة بنفس الرابط ← 404.
 * عشان كده أي Route حقيقي (الكتالوج وغيره) دايمًا بيكسب على الصفحات.
 */
class SiteFallbackController
{
    public function __invoke(Request $request)
    {
        // 🛡 طلب لوحة (Livewire) وصل هنا = جدار الحماية (ModSecurity) منعه وApache حوّله GET (05 #40)
        // ← علامة بتظهر في الصيانة ← حالة السيرفر
        if (str_starts_with($request->path(), 'livewire-')) {
            rescue(fn () => \Illuminate\Support\Facades\Cache::put('system:livewire_blocked_at', now()->toIso8601String(), now()->addDays(7)), report: false);
            abort(404);
        }
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            abort(404);
        }

        $path = Redirect::normalizePath('/' . $request->path());

        $redirect = Redirect::active()->where('from_path', $path)->first();
        if ($redirect && Redirect::normalizePath($redirect->to_url) !== $path) {
            // العدّاد من غير ما يتسجّل كتعديل في السجل
            DB::table('redirects')->where('id', $redirect->id)
                ->update(['hits' => DB::raw('hits + 1'), 'last_hit_at' => now()]);

            $to = str_starts_with($redirect->to_url, '/') ? url($redirect->to_url) : $redirect->to_url;

            return redirect()->to($to, in_array($redirect->status_code, [301, 302], true) ? $redirect->status_code : 301);
        }

        $resolved = SiteRoutes::resolve($request);
        if ($resolved !== null) {
            return $resolved;
        }

        $page = Page::published()->where('slug', ltrim($path, '/'))->first();
        if ($page) {
            // F-83: صفحة خاصة — شاشة الباسورد لحد ما تتفتح (ومفيش كاش ولا أرشفة في الحالتين)
            if ($page->locked()) {
                return response()->view($page->isUnlocked() ? 'site.page' : 'site.page-locked', ['page' => $page])
                    ->header('Cache-Control', 'private, no-store, max-age=0')->header('X-Robots-Tag', 'noindex, nofollow');
            }

            return view('site.page', ['page' => $page]);
        }
        if (rescue(fn () => app(\Modules\System\Settings\SeoSettings::class)->log_404, true, false)) {   // SEO-1: سجل الـ 404
            \Modules\Content\Models\NotFoundLog::record($path, $request->headers->get('referer'));
        }

        abort(404);
    }
}
