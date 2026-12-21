<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Processing = 'processing';
    case ReadyForPickup = 'ready_for_pickup';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Konfirmasi',
            self::Accepted => 'Diterima',
            self::Processing => 'Diproses',
            self::ReadyForPickup => 'Siap Diambil',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * @return list<self>
     */
    public function sellerTargets(): array
    {
        return match ($this) {
            self::Pending => [self::Accepted, self::Rejected, self::Cancelled],
            self::Accepted => [self::Processing, self::Cancelled],
            self::Processing => [self::ReadyForPickup, self::Completed],
            self::ReadyForPickup => [self::Completed],
            self::Completed, self::Rejected, self::Cancelled => [],
        };
    }

    public function buyerCanCancel(): bool
    {
        return $this === self::Pending || $this === self::Accepted;
    }

    public function isTerminal(): bool
    {
        return $this === self::Completed || $this === self::Rejected || $this === self::Cancelled;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ],
            self::cases(),
        );
    }
}
