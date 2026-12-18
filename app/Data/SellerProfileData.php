<?php

declare(strict_types=1);

namespace App\Data;

final readonly class SellerProfileData
{
    public function __construct(
        public string $sellerName,
        public ?string $description,
        public string $contact,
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
            sellerName: trim((string) $validated['seller_name']),
            description: self::optionalString($validated['description'] ?? null),
            contact: trim((string) $validated['contact']),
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
