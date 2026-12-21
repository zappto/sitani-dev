<?php

declare(strict_types=1);

namespace App\Data;

use App\Data\Support\OptionalValue;

final readonly class OrderData
{
    /** @param array<string, mixed> $validated */
    public static function fromValidated(array $validated): self
    {
        $productId = trim((string) $validated['product_id']);
        $quantity = (int) $validated['quantity'];
        $notes = OptionalValue::string($validated['notes'] ?? null);
        $idempotencyKey = trim((string) $validated['idempotency_key']);

        return new self($productId, $quantity, $notes, $idempotencyKey);
    }

    public function __construct(
        public string $productId,
        public int $quantity,
        public ?string $notes,
        public string $idempotencyKey,
    ) {}
}
