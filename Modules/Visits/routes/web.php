<?php

use Illuminate\Support\Facades\Route;
use Modules\Visits\Http\Controllers\VisitReportController;

/** 🧾 تقرير زيارة للعميل (V-1) — بالتوكن، من غير أسعار · مقفول = 404 */
Route::middleware(['web', 'throttle:30,1'])->group(function () {
    Route::get('/r/{token}', [VisitReportController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->name('visits.report');
    Route::get('/r/{token}/f/{i}', [VisitReportController::class, 'file'])->where(['token' => '[A-Za-z0-9]{40}', 'i' => '\d{1,2}'])->name('visits.report.file');
});
