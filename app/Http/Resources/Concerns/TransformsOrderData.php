<?php

declare(strict_types=1);

namespace App\Http\Resources\Concerns;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\Request;
use LogicException;

trait TransformsOrderData
{
    /**
     * @return array<int, array<string, mixed>>
     */
    protected function orderItems(Order $order): array
    {
        return $order->items
            ->map(static fn (OrderItem $item): array => [
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'price' => $item->price,
                'subtotal' => $item->subtotal,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function orderHeader(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'payment_status' => $order->payment_status->value,
            'payment_status_label' => $order->payment_status->label(),
            'total_amount' => $order->total_amount,
        ];
    }

    protected function resolveOrder(): Order
    {
        $resource = $this->resource;

        if (! $resource instanceof Order) {
            throw new LogicException('Order resource expected.');
        }

        return $resource;
    }

    protected function viewerIsSeller(Request $request, Order $order): bool
    {
        $user = $request->user();

        return $user instanceof User && $order->seller_id === $user->id;
    }

    protected function viewerIsBuyer(Request $request, Order $order): bool
    {
        $user = $request->user();

        return $user instanceof User && $order->buyer_id === $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    protected function summaryPayload(Request $request): array
    {
        $order = $this->resolveOrder();
        $isSeller = $this->viewerIsSeller($request, $order);
        $counterpartyName = $isSeller
            ? $order->buyer->name
            : ($order->seller->sellerProfile instanceof SellerProfile
                ? $order->seller->sellerProfile->seller_name
                : null);

        return [
            ...$this->orderHeader($order),
            'created_at' => $order->created_at?->toIso8601String(),
            'counterparty_name' => $counterpartyName,
            'items' => $this->orderItems($order),
        ];
    }
}
