<?php

declare(strict_types=1);

use App\Data\CatalogSearchData;

test('reads radius from validated catalog input', function () {
    $withRadius = CatalogSearchData::fromValidated([
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
        'radius_km' => '10',
    ]);
    $withoutRadius = CatalogSearchData::fromValidated([
        'latitude' => '-6.9903',
        'longitude' => '110.4229',
    ]);
    $radiusOnly = CatalogSearchData::fromValidated(['radius_km' => '10']);

    expect($withRadius->radiusKm)->toBe(10)
        ->and($withRadius->hasRadius())->toBeTrue()
        ->and($withoutRadius->radiusKm)->toBeNull()
        ->and($withoutRadius->hasRadius())->toBeFalse()
        ->and($radiusOnly->radiusKm)->toBe(10)
        ->and($radiusOnly->hasRadius())->toBeFalse();
});
