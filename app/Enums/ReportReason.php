<?php

declare(strict_types=1);

namespace App\Enums;

enum ReportReason: string
{
    case NotAsDescribed = 'not_as_described';
    case Prohibited = 'prohibited';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::NotAsDescribed => 'Tidak sesuai deskripsi',
            self::Prohibited => 'Melanggar ketentuan',
            self::Other => 'Lainnya',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $reason): array => [
                'value' => $reason->value,
                'label' => $reason->label(),
            ],
            self::cases(),
        );
    }
}
