<?php

use Illuminate\Support\Facades\Route;
use Modules\Reports\Http\Controllers\PrintController;
use Modules\Reports\Http\Controllers\PriceModeController;

/** 🖨 طباعة التقارير (R-1) — للموظفين بصلاحية التقرير بس (الفحص جوه الكنترولر) */
Route::middleware(['web', 'throttle:30,1'])->get('/admin-print/report', PrintController::class)->name('reports.print');

/** 🔒 وضع الأسعار (R-4) */
Route::middleware('web')->prefix('price-mode')->name('price-mode.')->group(function () {
    Route::get('/', [PriceModeController::class, 'form'])->middleware('throttle:30,1')->name('form');
    Route::post('/start', [PriceModeController::class, 'start'])->middleware('throttle:12,1')->name('start');
    Route::get('/end', [PriceModeController::class, 'end'])->name('end');
    Route::get('/prices', [PriceModeController::class, 'prices'])->middleware('throttle:120,1')->name('prices');
    Route::get('/register-device', [PriceModeController::class, 'register'])->middleware(['signed', 'throttle:10,1'])->name('register');
});
