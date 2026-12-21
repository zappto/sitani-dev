<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\OrderStatus;

final class OrderStatusChangedNotification extends OrderNotification
{
    private function __construct(
        string $orderId,
        string $orderNumber,
        private readonly OrderStatus $status,
        private readonly string $url,
    ) {
        parent::__construct($orderId, $orderNumber);
    }

    public static function forBuyer(string $orderId, string $orderNumber, OrderStatus $status): self
    {
        return new self($orderId, $orderNumber, $status, '/orders/'.$orderId);
    }

    public static function forSeller(string $orderId, string $orderNumber, OrderStatus $status): self
    {
        return new self($orderId, $orderNumber, $status, '/seller/orders/'.$orderId);
    }

    protected function kind(): string
    {
        return 'order_status_changed';
    }

    /**
     * @return array{status: string, status_label: string, url: string}
     */
    protected function payload(): array
    {
        return [
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'url' => $this->url,
        ];
    }
}
