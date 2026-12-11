<?php

use Illuminate\Support\Facades\Route;
use Modules\System\Http\Controllers\TrainingController;

// زرار وضع التدريب (فوق في اللوحة)
Route::middleware(['web', 'auth'])->post('/_system/training/toggle', [TrainingController::class, 'toggle'])
    ->name('system.training.toggle');
