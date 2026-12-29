<?php

use Illuminate\Support\Facades\Route;
use Modules\System\Http\Controllers\HelpFeedbackController;
use Modules\System\Http\Controllers\TrainingController;

// زرار وضع التدريب (فوق في اللوحة)
Route::middleware(['web', 'auth'])->post('/_system/training/toggle', [TrainingController::class, 'toggle'])
    ->name('system.training.toggle');

// 👍👎 الشروحات (CLOSE-4) — للوحة والموقع · GET من غير CSRF (عدّاد بس، مفيش بيانات شخصية)
Route::middleware(['web', 'throttle:40,1'])->get('/help/f', [HelpFeedbackController::class, 'store'])->name('help.feedback');

// V-3: ربط حساب تيك توك (OAuth) — للي يقدر يفتح شاشة الفيديوهات
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/_system/tiktok/connect', [\Modules\System\Http\Controllers\TikTokConnectController::class, 'start'])->name('system.tiktok.connect');
    Route::get('/_system/tiktok/callback', [\Modules\System\Http\Controllers\TikTokConnectController::class, 'callback'])->name('system.tiktok.callback');
    // FIX-123: ربط Google Drive للنسخ الاحتياطية
    Route::get('/_system/google-drive/connect', [\Modules\System\Http\Controllers\GoogleDriveConnectController::class, 'start'])->name('system.gdrive.connect');
    Route::get('/_system/google-drive/callback', [\Modules\System\Http\Controllers\GoogleDriveConnectController::class, 'callback'])->name('system.gdrive.callback');
});
