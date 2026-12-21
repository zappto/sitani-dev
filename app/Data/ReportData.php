<?php

declare(strict_types=1);

namespace App\Data;

use App\Data\Support\OptionalValue;
use App\Enums\ReportReason;

final readonly class ReportData
{
    public function __construct(
        public ReportReason $reason,
        public ?string $details,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $reason = $validated['reason'] ?? null;

        return new self(
            reason: $reason instanceof ReportReason
                ? $reason
                : ReportReason::from((string) $reason),
            details: OptionalValue::string($validated['details'] ?? null),
        );
    }
}
