<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final readonly class GeoBoundingBox
{
    private const float KM_PER_DEGREE = 111.045;

    private const float MIN_LATITUDE = -90.0;

    private const float MAX_LATITUDE = 90.0;

    private const float MIN_LONGITUDE = -180.0;

    private const float MAX_LONGITUDE = 180.0;

    private const float POLE_COSINE_EPSILON = 1.0e-6;

    public function __construct(
        public float $minLatitude,
        public float $maxLatitude,
        public float $minLongitude,
        public float $maxLongitude,
    ) {}

    public static function around(float $latitude, float $longitude, int $radiusKm): self
    {
        if ($radiusKm <= 0) {
            throw new InvalidArgumentException('Radius harus lebih besar dari nol.');
        }

        $clampedLatitude = max(self::MIN_LATITUDE, min(self::MAX_LATITUDE, $latitude));
        $clampedLongitude = max(self::MIN_LONGITUDE, min(self::MAX_LONGITUDE, $longitude));
        $latitudeDelta = $radiusKm / self::KM_PER_DEGREE;
        $cosine = abs(cos(deg2rad($clampedLatitude)));
        $longitudeDelta = $cosine < self::POLE_COSINE_EPSILON
            ? null
            : $radiusKm / (self::KM_PER_DEGREE * $cosine);
        $coversAllLongitudes = $longitudeDelta === null || $longitudeDelta >= self::MAX_LONGITUDE;

        return new self(
            max(self::MIN_LATITUDE, $clampedLatitude - $latitudeDelta),
            min(self::MAX_LATITUDE, $clampedLatitude + $latitudeDelta),
            $coversAllLongitudes ? self::MIN_LONGITUDE : max(self::MIN_LONGITUDE, $clampedLongitude - $longitudeDelta),
            $coversAllLongitudes ? self::MAX_LONGITUDE : min(self::MAX_LONGITUDE, $clampedLongitude + $longitudeDelta),
        );
    }
}
