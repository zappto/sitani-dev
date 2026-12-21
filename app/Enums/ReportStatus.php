<?php

declare(strict_types=1);

namespace App\Enums;

enum ReportStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Menunggu',
            self::Resolved => 'Selesai',
            self::Dismissed => 'Ditolak',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Open;
    }

    /**
     * @return list<self>
     */
    public static function adminTargets(): array
    {
        return [self::Resolved, self::Dismissed];
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        $result = [];

        foreach (self::cases() as $status) {
            $result[] = ['value' => $status->value, 'label' => $status->label()];
        }

        return $result;
    }
}
