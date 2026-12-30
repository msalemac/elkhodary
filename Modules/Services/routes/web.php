<?php

use Illuminate\Support\Facades\Route;
use Modules\Services\Http\Controllers\ServicesController;

/** 🔧 الخدمات (S-2) — قبل صايد الروابط (Content) */
Route::middleware('web')->group(function () {
    Route::get('/services', [ServicesController::class, 'index'])->name('services.index');
    Route::get('/services/c/{slug}', [ServicesController::class, 'category'])->where('slug', '[^/]+')->name('services.category');   // F-82
    Route::get('/services/{slug}', [ServicesController::class, 'show'])->where('slug', '[^/]+')->name('services.show');
    Route::get('/faq', [\Modules\Services\Http\Controllers\FaqController::class, 'index'])->name('faq');   // S-4
    Route::get('/our-work', [\Modules\Services\Http\Controllers\JobsController::class, 'index'])->name('jobs.index');   // S-5
    Route::get('/our-work/{job}', [\Modules\Services\Http\Controllers\JobsController::class, 'show'])->whereNumber('job')->name('jobs.show');   // FIX-132
    // H-2: ضغطة إعلان ← يتعد ← يروح للرابط (nofollow)
    Route::get('/ad/{key}', function (string $key) {
        $ad = \Modules\Services\Models\AdSlot::live($key);
        abort_unless($ad && $ad->url, 404);
        \Illuminate\Support\Facades\DB::table('ad_slots')->where('id', $ad->id)->increment('clicks');

        return redirect()->away($ad->url)->header('X-Robots-Tag', 'noindex, nofollow');
    })->where('key', '[a-z_]+')->middleware('throttle:60,1')->name('ad.go');
});
