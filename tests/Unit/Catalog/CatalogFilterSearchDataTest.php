<?php

declare(strict_types=1);

use App\Data\CatalogSearchData;

test('parses catalog filters and location from validated input', function () {
    $data = CatalogSearchData::fromValidated([
        'q' => '  Bayam Segar ',
        'category_id' => '  9a8b7c6d-5e4f-4a3b-8c2d-1e0f9a8b7c6d  ',
        'min_price' => '5000',
        'max_price' => '20000',
        'address' => '  Simpang Lima, Semarang  ',
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]);

    expect($data->keyword)->toBe('Bayam Segar')
        ->and($data->categoryId)->toBe('9a8b7c6d-5e4f-4a3b-8c2d-1e0f9a8b7c6d')
        ->and($data->minPrice)->toBe(5000)
        ->and($data->maxPrice)->toBe(20000)
        ->and($data->address)->toBe('Simpang Lima, Semarang')
        ->and($data->latitude)->toBe(-6.9903)
        ->and($data->longitude)->toBe(110.4229)
        ->and($data->hasLocation())->toBeTrue();
});

test('normalizes blank catalog filters to null', function () {
    $data = CatalogSearchData::fromValidated([
        'q' => '   ',
        'category_id' => ' ',
        'min_price' => '',
        'max_price' => null,
        'address' => '  ',
        'latitude' => '',
        'longitude' => '  ',
    ]);

    expect($data->keyword)->toBeNull()
        ->and($data->categoryId)->toBeNull()
        ->and($data->minPrice)->toBeNull()
        ->and($data->maxPrice)->toBeNull()
        ->and($data->address)->toBeNull()
        ->and($data->latitude)->toBeNull()
        ->and($data->longitude)->toBeNull()
        ->and($data->hasLocation())->toBeFalse();
});

test('missing catalog filters default to null and partial coordinates are not a location', function () {
    $empty = CatalogSearchData::fromValidated([]);
    $partial = CatalogSearchData::fromValidated([
        'latitude' => '-6.9903',
    ]);

    expect($empty->keyword)->toBeNull()
        ->and($empty->categoryId)->toBeNull()
        ->and($empty->minPrice)->toBeNull()
        ->and($empty->maxPrice)->toBeNull()
        ->and($empty->address)->toBeNull()
        ->and($empty->latitude)->toBeNull()
        ->and($empty->longitude)->toBeNull()
        ->and($empty->hasLocation())->toBeFalse()
        ->and($partial->latitude)->toBe(-6.9903)
        ->and($partial->longitude)->toBeNull()
        ->and($partial->hasLocation())->toBeFalse();
});

test('keeps legacy keyword constructor compatible', function () {
    $data = new CatalogSearchData('Bayam');

    expect($data->keyword)->toBe('Bayam')
        ->and($data->likePattern())->toBe('%Bayam%')
        ->and($data->categoryId)->toBeNull()
        ->and($data->minPrice)->toBeNull()
        ->and($data->maxPrice)->toBeNull()
        ->and($data->hasLocation())->toBeFalse();
});
