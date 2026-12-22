<?php

declare(strict_types=1);

use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('products/{product}/order', [OrderController::class, 'create'])->name('orders.create');
    Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:global')->name('orders.store');
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}/review', [ReviewController::class, 'create'])->name('orders.reviews.create');
    Route::post('orders/{order}/review', [ReviewController::class, 'store'])
        ->middleware('throttle:global')
        ->name('orders.reviews.store');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}/cancel', [OrderController::class, 'cancel'])
        ->middleware('throttle:global')
        ->name('orders.cancel');
});
