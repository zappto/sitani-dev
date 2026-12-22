<?php

declare(strict_types=1);

namespace App\Enums;

enum ReviewStatus: string
{
    case Visible = 'visible';
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::Visible => 'Tampil',
            self::Hidden => 'Disembunyikan',
        };
    }

    public function isVisible(): bool
    {
        return $this === self::Visible;
    }
}
