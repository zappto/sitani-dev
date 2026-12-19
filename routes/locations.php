<?php

declare(strict_types=1);

use App\Http\Controllers\Location\LocationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'throttle:global'])->group(function () {
    Route::get('locations/search', [LocationController::class, 'search'])
        ->name('locations.search');
    Route::get('locations/reverse', [LocationController::class, 'reverse'])
        ->name('locations.reverse');
});
