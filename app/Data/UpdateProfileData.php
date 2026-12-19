<?php

declare(strict_types=1);

namespace App\Data;

final readonly class UpdateProfileData
{
    public function __construct(
        public string $name,
        public string $email,
        public ?string $phone,
        public ?string $address,
        public ?float $latitude,
        public ?float $longitude,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        return new self(
            name: (string) $validated['name'],
            email: (string) $validated['email'],
            phone: self::nullableString($validated['phone'] ?? null),
            address: self::nullableString($validated['address'] ?? null),
            latitude: self::optionalFloat($validated['latitude'] ?? null),
            longitude: self::optionalFloat($validated['longitude'] ?? null),
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private static function optionalFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }
}
