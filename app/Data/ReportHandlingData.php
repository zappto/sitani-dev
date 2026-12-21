<?php

declare(strict_types=1);

namespace App\Data;

use App\Data\Support\OptionalValue;
use App\Enums\ReportStatus;

final readonly class ReportHandlingData
{
    /** @param array<string, mixed> $validated */
    public static function fromValidated(array $validated): self
    {
        return new self(
            self::parseStatus($validated['status'] ?? null),
            OptionalValue::string($validated['admin_note'] ?? null),
        );
    }

    public function __construct(public ReportStatus $status, public ?string $note) {}

    public function isResolved(): bool
    {
        return $this->status === ReportStatus::Resolved;
    }

    private static function parseStatus(mixed $value): ReportStatus
    {
        return $value instanceof ReportStatus
            ? $value
            : ReportStatus::from((string) $value);
    }
}
