<?php

declare(strict_types=1);

namespace App\Data;

final readonly class LocationPlaceData
{
    public function __construct(
        public string $label,
        public float $latitude,
        public float $longitude,
    ) {}

    /**
     * @param  array<string, mixed>  $feature
     */
    public static function fromGeoapifyFeature(array $feature): ?self
    {
        $properties = $feature['properties'] ?? null;

        if (! is_array($properties)) {
            return null;
        }

        $label = $properties['formatted'] ?? null;

        if (! is_string($label) || trim($label) === '') {
            return null;
        }

        $latitude = self::coordinate($properties['lat'] ?? null, -90, 90);
        $longitude = self::coordinate($properties['lon'] ?? null, -180, 180);

        if ($latitude === null || $longitude === null) {
            return null;
        }

        return new self(trim($label), $latitude, $longitude);
    }

    /**
     * @param  array<int, mixed>  $features
     * @return list<self>
     */
    public static function listFromGeoapifyFeatures(array $features, int $limit = 5): array
    {
        $places = [];

        foreach ($features as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $place = self::fromGeoapifyFeature($feature);

            if ($place === null) {
                continue;
            }

            $places[] = $place;

            if (count($places) >= $limit) {
                break;
            }
        }

        return $places;
    }

    /**
     * @return array{label: string, latitude: float, longitude: float}
     */
    public function toArray(): array
    {
        return [
            'label' => $this->label,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }

    private static function coordinate(mixed $value, float $min, float $max): ?float
    {
        if (! is_int($value) && ! is_float($value) && ! is_string($value)) {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        return is_finite($number) && $number >= $min && $number <= $max
            ? $number
            : null;
    }
}
