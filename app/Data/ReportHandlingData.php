<?php

declare(strict_types=1);

namespace App\Data;

use App\Data\Support\OptionalValue;
use App\Enums\ReportStatus;

final readonly class ReportHandlingData
{
    public function __construct(
        public ReportStatus $status,
        public ?string $note,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $status = $validated['status'] ?? null;

        return new self(
            status: $status instanceof ReportStatus
                ? $status
                : ReportStatus::from((string) $status),
            note: OptionalValue::string($validated['admin_note'] ?? null),
        );
    }
}
