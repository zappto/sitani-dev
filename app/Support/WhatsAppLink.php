<?php

declare(strict_types=1);

namespace App\Support;

final class WhatsAppLink
{
    private const int MIN_DIGITS = 8;

    private const int MAX_DIGITS = 15;

    public static function build(string $contact, string $message): ?string
    {
        $number = self::normalizeNumber($contact);

        if ($number === null) {
            return null;
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    private static function normalizeNumber(string $contact): ?string
    {
        $trimmed = trim($contact);

        if (str_starts_with($trimmed, '+')) {
            $trimmed = substr($trimmed, 1);
        }

        $pattern = '/\A[0-9]{'.self::MIN_DIGITS.','.self::MAX_DIGITS.'}\z/';

        if (preg_match($pattern, $trimmed) !== 1) {
            return null;
        }

        if (str_starts_with($trimmed, '0')) {
            return '62'.substr($trimmed, 1);
        }

        return $trimmed;
    }
}
