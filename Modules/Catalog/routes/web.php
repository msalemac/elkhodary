<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\FitmentController;
use Modules\Catalog\Http\Controllers\FitmentToolsController;
use Modules\Catalog\Http\Controllers\ShareImageController;
use Modules\Catalog\Http\Controllers\StoreController;
use Modules\Catalog\Http\Controllers\TrackController;

// 🛒 الموقع (STEP 18/19/22/25) — الأقسام والأصناف نفسها بتتحل من SiteRoutes (مش هنا)
Route::middleware('web')->group(function () {
    Route::get('/search', [StoreController::class, 'search'])->name('store.search')->middleware('throttle:60,1');
    // CLOSE-3: اقتراحات وانت بتكتب · صورة المشاركة 1200×630
    Route::get('/search/suggest', [StoreController::class, 'suggest'])->name('store.search.suggest')->middleware('throttle:120,1');
    Route::get('/og/{code}.jpg', [ShareImageController::class, 'show'])->where('code', '[A-Za-z0-9\-]+')->name('store.og')->middleware('throttle:60,1');
    Route::get('/contact', [StoreController::class, 'contact'])->name('store.contact');
    Route::get('/payments', [StoreController::class, 'payments'])->name('store.payments');
    Route::get('/offers', [StoreController::class, 'offers'])->name('store.offers');   // O-1
    Route::get('/shop', [StoreController::class, 'shop'])->name('store.shop');   // FIX-103: المعرض — كل المنتجات
    Route::post('/inquiry', [StoreController::class, 'inquiry'])->name('store.inquiry')->middleware('throttle:5,1');
    // 🛞 اختار لعربيتك (STEP 25) — الأدوات قبل الـ {make} عشان ما تتلخبطش
    Route::get('/fitment', [FitmentController::class, 'index'])->name('fitment');
    Route::prefix('fitment/api')->middleware('throttle:120,1')->group(function () {
        Route::get('models', [FitmentController::class, 'models'])->name('fitment.api.models');
        Route::get('years', [FitmentController::class, 'years'])->name('fitment.api.years');
        Route::get('trims', [FitmentController::class, 'trims'])->name('fitment.api.trims');
        Route::get('check', [FitmentController::class, 'check'])->name('fitment.api.check');
    });
    // 🛞 أدوات المقاسات (STEP 22)
    Route::get('/fitment/tools', [FitmentToolsController::class, 'tools'])->name('fitment.tools');   // F-80
    Route::post('/fitment/tools/unlock', [FitmentToolsController::class, 'unlock'])->middleware('throttle:6,10')->name('fitment.tools.unlock');   // FIX-137
    Route::get('/fitment/read-your-tire', [FitmentToolsController::class, 'read'])->name('fitment.read');
    Route::get('/fitment/calculator', [FitmentToolsController::class, 'calculator'])->name('fitment.calculator');
    Route::get('/fitment/compare', [FitmentToolsController::class, 'compare'])->name('fitment.compare');
    Route::get('/fitment/{make}/{model}/{year}', [FitmentController::class, 'result'])->whereNumber('year')->name('fitment.result');
    // 📈 ضغطات واتساب (CLOSE-2) — GET عشان sendBeacon/fetch keepalive من غير CSRF، ومن غير أي بيانات شخصية
    Route::get('/t/wa', [TrackController::class, 'wa'])->name('track.wa')->middleware('throttle:30,1');
    Route::post('/notify-me', [StoreController::class, 'notify'])->name('store.notify')->middleware('throttle:5,1');
});
