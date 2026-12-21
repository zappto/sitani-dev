<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

final class NotificationContent
{
    private const string UUID_PATTERN = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

    /**
     * @param  array<array-key, mixed>  $data
     * @return array{kind: string, title: string, message: string, url: string|null}
     */
    public static function fromData(array $data): array
    {
        $kind = $data['kind'] ?? null;
        $orderNumber = self::text($data['order_number'] ?? null, 40);
        $url = self::safeUrl($data['url'] ?? null);

        if ($kind === 'new_order' && $orderNumber !== null) {
            $productName = self::text($data['product_name'] ?? null, 100) ?? 'produk';

            return [
                'kind' => 'new_order',
                'title' => 'Pesanan Baru',
                'message' => "Pesanan {$orderNumber} untuk {$productName} menunggu konfirmasi Anda.",
                'url' => $url,
            ];
        }

        if ($kind === 'order_status_changed' && $orderNumber !== null) {
            $statusLabel = self::text($data['status_label'] ?? null, 40) ?? 'diperbarui';

            return [
                'kind' => 'order_status_changed',
                'title' => 'Status Pesanan Diperbarui',
                'message' => "Pesanan {$orderNumber} kini berstatus {$statusLabel}.",
                'url' => $url,
            ];
        }

        return [
            'kind' => 'unknown',
            'title' => 'Notifikasi',
            'message' => 'Anda memiliki pembaruan aktivitas.',
            'url' => null,
        ];
    }

    private static function text(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        return mb_substr($trimmed, 0, $maxLength);
    }

    private static function safeUrl(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $pattern = '/\A\/(?:orders|seller\/orders)\/'.self::UUID_PATTERN.'\z/';

        if (preg_match($pattern, $value) !== 1 || ! Str::isUuid(basename($value))) {
            return null;
        }

        return $value;
    }
}
