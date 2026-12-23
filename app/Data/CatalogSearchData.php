<?php

declare(strict_types=1);

namespace App\Data;

final readonly class CatalogSearchData
{
    public function __construct(
        public ?string $keyword,
        public ?string $categoryId = null,
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public ?string $address = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?int $radiusKm = null,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $keyword = $validated['q'] ?? null;
        $categoryId = $validated['category_id'] ?? null;
        $minPrice = $validated['min_price'] ?? null;
        $maxPrice = $validated['max_price'] ?? null;
        $address = $validated['address'] ?? null;
        $latitude = $validated['latitude'] ?? null;
        $longitude = $validated['longitude'] ?? null;
        $radiusKm = $validated['radius_km'] ?? null;

        return new self(
            self::stringOrNull($keyword),
            self::stringOrNull($categoryId),
            self::intOrNull($minPrice),
            self::intOrNull($maxPrice),
            self::stringOrNull($address),
            self::floatOrNull($latitude),
            self::floatOrNull($longitude),
            self::intOrNull($radiusKm),
        );
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function hasRadius(): bool
    {
        return $this->hasLocation() && $this->radiusKm !== null && $this->radiusKm > 0;
    }

    public function likePattern(): ?string
    {
        if ($this->keyword === null) {
            return null;
        }

        $escaped = str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            $this->keyword,
        );

        return '%'.$escaped.'%';
    }

    private static function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function intOrNull(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && is_numeric($value) ? (int) $value : null;
    }

    private static function floatOrNull(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        return is_string($value) && is_numeric($value) ? (float) $value : null;
    }
}
