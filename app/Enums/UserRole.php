<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Buyer = 'buyer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Buyer => 'Pembeli',
            self::Admin => 'Admin',
        };
    }
}
