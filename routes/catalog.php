<?php

declare(strict_types=1);

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;

Route::get('products', [CatalogController::class, 'index'])
    ->name('products.index');
Route::get('products/{product}', [CatalogController::class, 'show'])
    ->name('products.show');
