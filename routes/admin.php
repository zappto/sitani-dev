<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SellerController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('{user}', [UserController::class, 'show'])->name('show');
        Route::patch('{user}/status', [UserController::class, 'updateStatus'])
            ->middleware('throttle:global')
            ->name('update-status');
    });

    Route::prefix('sellers')->name('sellers.')->group(function () {
        Route::get('/', [SellerController::class, 'index'])->name('index');
        Route::patch('{sellerProfile}/status', [SellerController::class, 'updateStatus'])
            ->middleware('throttle:global')
            ->name('update-status');
    });

    Route::prefix('products')->name('products.')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::patch('{product}/takedown', [ProductController::class, 'takedown'])
            ->middleware('throttle:global')
            ->name('takedown');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('{report}', [ReportController::class, 'show'])->name('show');
        Route::patch('{report}', [ReportController::class, 'update'])
            ->middleware('throttle:global')
            ->name('update');
    });

    Route::prefix('reviews')->name('reviews.')->group(function () {
        Route::get('/', [ReviewController::class, 'index'])->name('index');
        Route::patch('{review}/takedown', [ReviewController::class, 'takedown'])
            ->middleware('throttle:global')
            ->name('takedown');
    });
});

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin/categories')->name('admin.categories.')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])->name('index');
    Route::get('create', [CategoryController::class, 'create'])->name('create');
    Route::post('/', [CategoryController::class, 'store'])->middleware('throttle:global')->name('store');
    Route::get('{category}/edit', [CategoryController::class, 'edit'])->name('edit');
    Route::patch('{category}', [CategoryController::class, 'update'])->middleware('throttle:global')->name('update');
});
