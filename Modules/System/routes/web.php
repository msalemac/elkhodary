<?php

use Illuminate\Support\Facades\Route;
use Modules\System\Http\Controllers\HelpFeedbackController;
use Modules\System\Http\Controllers\TrainingController;

// زرار وضع التدريب (فوق في اللوحة)
Route::middleware(['web', 'auth'])->post('/_system/training/toggle', [TrainingController::class, 'toggle'])
    ->name('system.training.toggle');

// 👍👎 الشروحات (CLOSE-4) — للوحة والموقع · GET من غير CSRF (عدّاد بس، مفيش بيانات شخصية)
Route::middleware(['web', 'throttle:40,1'])->get('/help/f', [HelpFeedbackController::class, 'store'])->name('help.feedback');
