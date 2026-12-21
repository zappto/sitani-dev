<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Notifications\Notification;

abstract class OrderNotification extends Notification
{
    protected function __construct(
        private readonly string $orderId,
        private readonly string $orderNumber,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'kind' => $this->kind(),
            ...$this->orderPayload(),
            ...$this->payload(),
        ];
    }

    abstract protected function kind(): string;

    /**
     * @return array<string, mixed>
     */
    abstract protected function payload(): array;

    protected function orderId(): string
    {
        return $this->orderId;
    }

    /**
     * @return array{order_id: string, order_number: string}
     */
    private function orderPayload(): array
    {
        return [
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
        ];
    }
}
