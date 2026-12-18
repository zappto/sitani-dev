<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\CategoryStatus;

final readonly class CategoryData
{
    public function __construct(
        public string $name,
        public ?string $description,
        public ?CategoryStatus $status,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $status = $validated['status'] ?? null;

        return new self(
            name: trim((string) $validated['name']),
            description: self::optionalString($validated['description'] ?? null),
            status: $status instanceof CategoryStatus
                ? $status
                : (is_string($status) && $status !== '' ? CategoryStatus::from($status) : null),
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
}
