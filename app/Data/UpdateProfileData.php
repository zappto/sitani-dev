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
            name: trim((string) $validated['name']),
            email: strtolower(trim((string) $validated['email'])),
            phone: self::optionalString($validated['phone'] ?? null),
            address: self::optionalString($validated['address'] ?? null),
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
