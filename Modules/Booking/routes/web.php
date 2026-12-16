<?php

use Illuminate\Support\Facades\Route;
use Modules\Booking\Http\Controllers\BookingController;

/** 📅 الحجز أونلاين (B-1) — مقفول = 404 (الفحص جوه الكنترولر) */
Route::middleware('web')->group(function () {
    Route::get('/booking', [BookingController::class, 'form'])->name('booking.form');
    Route::post('/booking', [BookingController::class, 'store'])->middleware('throttle:5,10')->name('booking.store');
});
