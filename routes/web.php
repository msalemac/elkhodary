<?php

use Illuminate\Support\Facades\Route;
use Modules\System\Settings\SeoSettings;

/*
|--------------------------------------------------------------------------
| الموقع العام
|--------------------------------------------------------------------------
| لوحة التحكم على مسار ADMIN_PATH (Filament). صفحات الكتالوج هتتضاف من موديولاتها.
*/

Route::view('/', 'site.home')->name('home');

// 📲 التطبيق PWA (STEP 21b-2) — sw.js لازم من الجذر · مقفول من المظهر ← الموقع والتطبيق ← 404
Route::controller(\Modules\System\Http\Controllers\PwaController::class)->group(function () {
    Route::get('/manifest.webmanifest', 'manifest')->name('pwa.manifest');
    Route::get('/sw.js', 'serviceWorker')->name('pwa.sw');
    Route::get('/offline', 'offline')->name('pwa.offline');
    Route::get('/pwa/icon-{size}.png', 'icon')->whereNumber('size')->name('pwa.icon');
});

// robots.txt ديناميكي: نسخة التطوير أو الأرشفة مقفولة من اللوحة ← ممنوع
// (لازم public/robots.txt يتمسح عشان الطلب يوصل هنا — docs/03 §3.1ط)
Route::get('/robots.txt', function () {
    $allow = app()->isProduction() && (bool) rescue(fn () => app(SeoSettings::class)->indexing_enabled, false, false);
    // مسار اللوحة مش بيتكتب هنا عن قصد (ما نعلنش عنه) — اللوحة نفسها noindex
    $body = $allow
        ? "User-agent: *\nDisallow: /livewire\nDisallow: /search\n" . (Route::has('sitemap') ? "\nSitemap: " . route('sitemap') . "\n" : '')
        : "User-agent: *\nDisallow: /\n";

    return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');
