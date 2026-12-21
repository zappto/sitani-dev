<?php

declare(strict_types=1);

use App\Http\Controllers\DashboardController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    return to_route('products.index');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/seller.php';
require __DIR__.'/admin.php';
require __DIR__.'/locations.php';
require __DIR__.'/catalog.php';
require __DIR__.'/orders.php';
require __DIR__.'/reports.php';
require __DIR__.'/notifications.php';
