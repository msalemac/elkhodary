<?php

use Illuminate\Support\Facades\Route;
use Modules\TradeIn\Http\Controllers\TradeInController;

/** ♻️ بيع طقمك القديم (L-1) — مقفول = 404 (الفحص جوه الكنترولر) */
Route::middleware('web')->group(function () {
    Route::get('/sell-your-set', [TradeInController::class, 'form'])->name('trade-in.form');
    Route::post('/sell-your-set', [TradeInController::class, 'store'])->middleware('throttle:4,10')->name('trade-in.store');
});
