<?php

declare(strict_types=1);

use App\Data\CategoryData;
use App\Enums\CategoryStatus;

test('parses and normalizes validated category data', function () {
    $data = CategoryData::fromValidated([
        'name' => '  Sayuran  ',
        'description' => '  Sayuran segar harian  ',
        'status' => 'inactive',
    ]);

    expect($data->name)->toBe('Sayuran')
        ->and($data->description)->toBe('Sayuran segar harian')
        ->and($data->status)->toBe(CategoryStatus::Inactive);
});

test('converts blank optional category values to null', function () {
    $data = CategoryData::fromValidated([
        'name' => 'Buah-buahan',
        'description' => '   ',
    ]);

    expect($data->description)->toBeNull()
        ->and($data->status)->toBeNull();
});
