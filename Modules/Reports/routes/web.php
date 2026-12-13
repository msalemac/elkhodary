<?php

use Illuminate\Support\Facades\Route;
use Modules\Reports\Http\Controllers\PrintController;

/** 🖨 طباعة التقارير (R-1) — للموظفين بصلاحية التقرير بس (الفحص جوه الكنترولر) */
Route::middleware(['web', 'throttle:30,1'])->get('/admin-print/report', PrintController::class)->name('reports.print');
