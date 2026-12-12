<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\StoreController;

// 🛒 الموقع (STEP 18) — الأقسام والأصناف نفسها بتتحل من SiteRoutes (مش هنا)
Route::middleware('web')->group(function () {
    Route::get('/search', [StoreController::class, 'search'])->name('store.search')->middleware('throttle:60,1');
    Route::post('/inquiry', [StoreController::class, 'inquiry'])->name('store.inquiry')->middleware('throttle:5,1');
    Route::post('/notify-me', [StoreController::class, 'notify'])->name('store.notify')->middleware('throttle:5,1');
});
