<?php

declare(strict_types=1);

namespace App\Notifications;

final class NewOrderNotification extends OrderNotification
{
    public function __construct(
        string $orderId,
        string $orderNumber,
        private readonly string $productName,
        private readonly int $totalAmount,
    ) {
        parent::__construct($orderId, $orderNumber);
    }

    protected function kind(): string
    {
        return 'new_order';
    }

    /**
     * @return array{product_name: string, total_amount: int, url: string}
     */
    protected function payload(): array
    {
        return [
            'product_name' => $this->productName,
            'total_amount' => $this->totalAmount,
            'url' => '/seller/orders/'.$this->orderId(),
        ];
    }
}
