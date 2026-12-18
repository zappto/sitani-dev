<?php

declare(strict_types=1);

namespace App\Data;

final readonly class CatalogSearchData
{
    public function __construct(
        public ?string $keyword,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $keyword = $validated['q'] ?? null;

        if (! is_string($keyword)) {
            return new self(null);
        }

        $trimmed = trim($keyword);

        return new self($trimmed === '' ? null : $trimmed);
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
}
