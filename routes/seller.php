<?php

declare(strict_types=1);

use App\Http\Controllers\Seller\OrderController;
use App\Http\Controllers\Seller\ProductController;
use App\Http\Controllers\Seller\PublicSellerController;
use App\Http\Controllers\Seller\ReportController;
use App\Http\Controllers\Seller\SellerProfileController;
use App\Http\Controllers\Seller\SellerRegistrationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('seller/register', [SellerRegistrationController::class, 'create'])
        ->name('seller.register');
    Route::post('seller/register', [SellerRegistrationController::class, 'store'])
        ->middleware('throttle:global')
        ->name('seller.register.store');
    Route::get('seller/profile', [SellerProfileController::class, 'edit'])
        ->name('seller.profile.edit');
    Route::patch('seller/profile', [SellerProfileController::class, 'update'])
        ->middleware('throttle:global')
        ->name('seller.profile.update');
});

Route::middleware(['auth', 'verified', 'seller'])->prefix('seller/products')->name('seller.products.')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('index');
    Route::get('create', [ProductController::class, 'create'])->name('create');
    Route::post('/', [ProductController::class, 'store'])->middleware('throttle:product-writes')->name('store');
    Route::get('{product}/edit', [ProductController::class, 'edit'])->name('edit');
    Route::patch('{product}', [ProductController::class, 'update'])->middleware('throttle:product-writes')->name('update');
    Route::delete('{product}', [ProductController::class, 'destroy'])->middleware('throttle:product-writes')->name('destroy');
});

Route::middleware(['auth', 'verified', 'seller'])->prefix('seller/reports')->name('seller.reports.')->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');
});

Route::middleware(['auth', 'verified', 'seller'])->prefix('seller/orders')->name('seller.orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::get('{order}', [OrderController::class, 'show'])->name('show');
    Route::patch('{order}/status', [OrderController::class, 'updateStatus'])->middleware('throttle:global')->name('update-status');
    Route::patch('{order}/payment', [OrderController::class, 'updatePaymentStatus'])->middleware('throttle:global')->name('update-payment');
});

Route::get('sellers/{sellerProfile}', [PublicSellerController::class, 'show'])
    ->name('sellers.show');
