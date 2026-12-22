<?php

declare(strict_types=1);

namespace App\Data;

final readonly class ReviewData
{
    public function __construct(
        public int $rating,
        public ?string $body,
    ) {}

    /**
     * @param  array{rating?: mixed, body?: mixed}  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $body = $validated['body'] ?? null;

        return new self(
            (int) ($validated['rating'] ?? 0),
            is_string($body) && trim($body) !== '' ? trim($body) : null,
        );
    }
}
