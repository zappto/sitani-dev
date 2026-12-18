<?php

declare(strict_types=1);

use App\Enums\CategoryStatus;
use App\Models\Category;
use Database\Seeders\CategorySeeder;

test('category seeder creates the five initial active categories idempotently', function () {
    $this->seed(CategorySeeder::class);
    $this->seed(CategorySeeder::class);

    $names = Category::query()->orderBy('name')->pluck('name')->all();

    expect($names)->toBe([
        'Beras dan hasil pangan',
        'Buah-buahan',
        'Hasil perkebunan',
        'Produk pertanian lainnya',
        'Sayuran',
    ])
        ->and(Category::query()->where('status', CategoryStatus::Active)->count())->toBe(5)
        ->and(Category::query()->count())->toBe(5);
});

test('category seeder preserves admin changes on existing categories', function () {
    $this->seed(CategorySeeder::class);

    $category = Category::query()->where('name', 'Sayuran')->firstOrFail();
    $category->status = CategoryStatus::Inactive;
    $category->description = 'Diubah admin';
    $category->save();

    $this->seed(CategorySeeder::class);

    $category->refresh();

    expect(Category::query()->count())->toBe(5)
        ->and($category->status)->toBe(CategoryStatus::Inactive)
        ->and($category->description)->toBe('Diubah admin');
});
