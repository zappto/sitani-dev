<?php

declare(strict_types=1);

use App\Data\LocationPlaceData;

test('parses a valid geoapify feature into location data', function () {
    $place = LocationPlaceData::fromGeoapifyFeature([
        'properties' => [
            'formatted' => '  Semarang, Jawa Tengah, Indonesia  ',
            'lat' => -6.9932,
            'lon' => 110.4203,
        ],
    ]);

    expect($place)->not->toBeNull()
        ->and($place->label)->toBe('Semarang, Jawa Tengah, Indonesia')
        ->and($place->latitude)->toBe(-6.9932)
        ->and($place->longitude)->toBe(110.4203)
        ->and($place?->toArray())->toBe([
            'label' => 'Semarang, Jawa Tengah, Indonesia',
            'latitude' => -6.9932,
            'longitude' => 110.4203,
        ]);
});

test('rejects malformed geoapify features', function (array $feature) {
    expect(LocationPlaceData::fromGeoapifyFeature($feature))->toBeNull();
})->with([
    'missing properties' => [[]],
    'properties not array' => [['properties' => 'invalid']],
    'missing label' => [['properties' => ['lat' => -6.9, 'lon' => 110.4]]],
    'blank label' => [['properties' => ['formatted' => '   ', 'lat' => -6.9, 'lon' => 110.4]]],
    'missing latitude' => [['properties' => ['formatted' => 'Semarang', 'lon' => 110.4]]],
    'missing longitude' => [['properties' => ['formatted' => 'Semarang', 'lat' => -6.9]]],
    'non numeric latitude' => [['properties' => ['formatted' => 'Semarang', 'lat' => 'abc', 'lon' => 110.4]]],
    'latitude out of range' => [['properties' => ['formatted' => 'Semarang', 'lat' => 91, 'lon' => 110.4]]],
    'longitude out of range' => [['properties' => ['formatted' => 'Semarang', 'lat' => -6.9, 'lon' => 181]]],
]);

test('filters malformed features and honors the limit', function () {
    $features = [
        ['properties' => ['formatted' => 'Pertama', 'lat' => -6.9, 'lon' => 110.4]],
        ['properties' => ['formatted' => 'Rusak', 'lat' => 'x', 'lon' => 110.4]],
        ['properties' => ['formatted' => 'Kedua', 'lat' => -7.0, 'lon' => 110.5]],
        ['properties' => ['formatted' => 'Ketiga', 'lat' => -7.1, 'lon' => 110.6]],
    ];

    $places = LocationPlaceData::listFromGeoapifyFeatures($features, 2);

    expect($places)->toHaveCount(2)
        ->and($places[0]->label)->toBe('Pertama')
        ->and($places[1]->label)->toBe('Kedua');
});
