<?php

use Illuminate\Support\Facades\Route;
use Modules\Services\Http\Controllers\ServicesController;

/** 🔧 الخدمات (S-2) — قبل صايد الروابط (Content) */
Route::middleware('web')->group(function () {
    Route::get('/services', [ServicesController::class, 'index'])->name('services.index');
    Route::get('/services/{slug}', [ServicesController::class, 'show'])->where('slug', '[^/]+')->name('services.show');
    Route::get('/faq', [\Modules\Services\Http\Controllers\FaqController::class, 'index'])->name('faq');   // S-4
    Route::get('/our-work', [\Modules\Services\Http\Controllers\JobsController::class, 'index'])->name('jobs.index');   // S-5
});
