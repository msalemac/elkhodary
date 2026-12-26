<?php

use Illuminate\Support\Facades\Route;
use Modules\Content\Http\Controllers\SiteFallbackController;
use Modules\Content\Http\Controllers\SitemapController;

Route::middleware('web')->group(function () {
    Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
    Route::post('/page-unlock/{page}', \Modules\Content\Http\Controllers\PageUnlockController::class)->middleware('throttle:6,10')->name('page.unlock');   // F-83

    // لازم يكون آخر حاجة: أي رابط مالوش Route ← تحويل أو صفحة أو 404
    Route::fallback(SiteFallbackController::class);
});
