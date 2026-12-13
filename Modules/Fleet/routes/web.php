<?php

use Illuminate\Support\Facades\Route;
use Modules\Fleet\Http\Controllers\FleetController;

/** 🚚 الشركات والأساطيل (L-2) — مقفول = 404 */
Route::middleware('web')->group(function () {
    Route::get('/fleet', [FleetController::class, 'page'])->name('fleet.page');
    Route::post('/fleet', [FleetController::class, 'store'])->middleware('throttle:4,10')->name('fleet.store');
});
