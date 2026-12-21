<?php

declare(strict_types=1);

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('products/{product}/report', [ReportController::class, 'create'])
        ->name('reports.create');
    Route::post('products/{product}/report', [ReportController::class, 'store'])
        ->middleware('throttle:global')
        ->name('reports.store');
});
