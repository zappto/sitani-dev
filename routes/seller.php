<?php

declare(strict_types=1);

use App\Http\Controllers\Seller\PublicSellerController;
use App\Http\Controllers\Seller\SellerProfileController;
use App\Http\Controllers\Seller\SellerRegistrationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('seller/register', [SellerRegistrationController::class, 'create'])
        ->name('seller.register');
    Route::post('seller/register', [SellerRegistrationController::class, 'store'])
        ->middleware('throttle:60,1')
        ->name('seller.register.store');
    Route::get('seller/profile', [SellerProfileController::class, 'edit'])
        ->name('seller.profile.edit');
    Route::patch('seller/profile', [SellerProfileController::class, 'update'])
        ->middleware('throttle:60,1')
        ->name('seller.profile.update');
});

Route::get('sellers/{sellerProfile}', [PublicSellerController::class, 'show'])
    ->name('sellers.show');
