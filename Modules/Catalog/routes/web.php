<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\FitmentToolsController;
use Modules\Catalog\Http\Controllers\StoreController;

// 🛒 الموقع (STEP 18/19/22) — الأقسام والأصناف نفسها بتتحل من SiteRoutes (مش هنا)
Route::middleware('web')->group(function () {
    Route::get('/search', [StoreController::class, 'search'])->name('store.search')->middleware('throttle:60,1');
    Route::get('/contact', [StoreController::class, 'contact'])->name('store.contact');
    Route::get('/payments', [StoreController::class, 'payments'])->name('store.payments');
    Route::post('/inquiry', [StoreController::class, 'inquiry'])->name('store.inquiry')->middleware('throttle:5,1');
    // 🛞 أدوات المقاسات (STEP 22) — /fitment نفسه (اختار لعربيتك) في STEP 25
    Route::get('/fitment/read-your-tire', [FitmentToolsController::class, 'read'])->name('fitment.read');
    Route::get('/fitment/calculator', [FitmentToolsController::class, 'calculator'])->name('fitment.calculator');
    Route::get('/fitment/compare', [FitmentToolsController::class, 'compare'])->name('fitment.compare');
    Route::post('/notify-me', [StoreController::class, 'notify'])->name('store.notify')->middleware('throttle:5,1');
});
