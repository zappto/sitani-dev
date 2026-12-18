<?php

declare(strict_types=1);

namespace App\Data;

final readonly class ProductData
{
    public function __construct(
        public string $categoryId,
        public string $name,
        public ?string $description,
        public int $price,
        public string $unit,
        public int $stock,
        public string $location,
        public ?float $latitude,
        public ?float $longitude,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            categoryId: trim((string) $validated['category_id']),
            name: trim((string) $validated['name']),
            description: self::optionalString($validated['description'] ?? null),
            price: (int) $validated['price'],
            unit: trim((string) $validated['unit']),
            stock: (int) $validated['stock'],
            location: trim((string) $validated['location']),
            latitude: self::optionalFloat($validated['latitude'] ?? null),
            longitude: self::optionalFloat($validated['longitude'] ?? null),
        );
    }

    private static function optionalString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function optionalFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }
}
