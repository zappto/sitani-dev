<?php

declare(strict_types=1);

use App\Support\GeoBoundingBox;

test('builds a conservative bounding box around a coordinate', function () {
    $box = GeoBoundingBox::around(-6.9903, 110.4229, 10);

    expect($box->minLatitude)->toEqualWithDelta(-7.08035, 0.001)
        ->and($box->maxLatitude)->toEqualWithDelta(-6.90025, 0.001)
        ->and($box->minLongitude)->toEqualWithDelta(110.33217, 0.001)
        ->and($box->maxLongitude)->toEqualWithDelta(110.51363, 0.001);
});

test('clamps latitude bounds and widens longitude range near the poles', function () {
    $northPole = GeoBoundingBox::around(89.9, 10.0, 100);
    $southPole = GeoBoundingBox::around(-89.9, -10.0, 100);

    expect($northPole->maxLatitude)->toBe(90.0)
        ->and($northPole->minLatitude)->toBeLessThan(89.9)
        ->and($northPole->minLongitude)->toBe(-180.0)
        ->and($northPole->maxLongitude)->toBe(180.0)
        ->and($southPole->minLatitude)->toBe(-90.0)
        ->and($southPole->minLongitude)->toBe(-180.0)
        ->and($southPole->maxLongitude)->toBe(180.0);
});

test('rejects a non positive radius', function (int $radiusKm) {
    expect(fn () => GeoBoundingBox::around(-6.9903, 110.4229, $radiusKm))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'zero' => [0],
    'negative' => [-5],
]);
