<?php

declare(strict_types=1);

use App\Data\ProductData;

test('parses and normalizes validated product data', function () {
    $data = ProductData::fromValidated([
        'category_id' => ' 00000000-0000-7000-8000-000000000001 ',
        'name' => '  Bayam Segar  ',
        'description' => '  Sayuran hijau segar  ',
        'price' => '5000',
        'unit' => ' ikat ',
        'stock' => '12',
        'location' => '  Semarang  ',
        'latitude' => '-6.9932',
        'longitude' => '110.4203',
    ]);

    expect($data->categoryId)->toBe('00000000-0000-7000-8000-000000000001')
        ->and($data->name)->toBe('Bayam Segar')
        ->and($data->description)->toBe('Sayuran hijau segar')
        ->and($data->price)->toBe(5000)
        ->and($data->unit)->toBe('ikat')
        ->and($data->stock)->toBe(12)
        ->and($data->location)->toBe('Semarang')
        ->and($data->latitude)->toBe(-6.9932)
        ->and($data->longitude)->toBe(110.4203);
});

test('converts blank optional product values to null', function () {
    $data = ProductData::fromValidated([
        'category_id' => '00000000-0000-7000-8000-000000000001',
        'name' => 'Bayam Segar',
        'description' => '   ',
        'price' => '5000',
        'unit' => 'ikat',
        'stock' => '0',
        'location' => 'Semarang',
        'latitude' => '',
        'longitude' => null,
    ]);

    expect($data->description)->toBeNull()
        ->and($data->price)->toBe(5000)
        ->and($data->stock)->toBe(0)
        ->and($data->latitude)->toBeNull()
        ->and($data->longitude)->toBeNull();
});
