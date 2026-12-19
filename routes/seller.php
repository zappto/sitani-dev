<?php

declare(strict_types=1);

use App\Http\Controllers\Seller\ProductController;
use App\Http\Controllers\Seller\PublicSellerController;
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

Route::get('sellers/{sellerProfile}', [PublicSellerController::class, 'show'])
    ->name('sellers.show');
