<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Review;
use App\Models\SellerProfile;
use Illuminate\Http\Request;

final class OrderDetailResource extends OrderResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $order = $this->resolveOrder();
        $isSeller = $this->viewerIsSeller($request, $order);
        $isBuyer = $this->viewerIsBuyer($request, $order);
        $sellerProfile = $isBuyer ? $order->seller->sellerProfile : null;

        $payload = [
            ...$this->orderHeader($order),
            'notes' => $order->notes,
            'created_at' => $order->created_at?->toIso8601String(),
            'items' => $this->orderItems($order),
            'histories' => $this->orderHistories($order),
            'available_actions' => $this->availableActions($order, $isBuyer, $isSeller),
            'seller' => $isBuyer
                ? ($sellerProfile instanceof SellerProfile
                    ? [
                        'seller_name' => $sellerProfile->seller_name,
                        'contact' => $sellerProfile->contact,
                        'location' => $sellerProfile->location,
                    ]
                    : null)
                : null,
            'buyer' => $isSeller
                ? [
                    'name' => $order->buyer->name,
                    'phone' => $order->buyer->phone,
                ]
                : null,
        ];

        if ($isBuyer) {
            $payload['can_review'] = $order->status === OrderStatus::Completed && $order->review === null;
            $payload['review'] = $order->review instanceof Review
                ? [
                    'rating' => $order->review->rating,
                    'body' => $order->review->body,
                    'status' => $order->review->status->value,
                    'status_label' => $order->review->status->label(),
                    'created_at' => $order->review->created_at?->toIso8601String(),
                ]
                : null;
        }

        return $payload;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function orderHistories(Order $order): array
    {
        return $order->statusHistories
            ->map(static fn (OrderStatusHistory $history): array => [
                'previous_status' => $history->previous_status?->value,
                'previous_status_label' => $history->previous_status?->label(),
                'new_status' => $history->new_status->value,
                'new_status_label' => $history->new_status->label(),
                'changed_by_name' => $history->changedBy?->name,
                'note' => $history->note,
                'created_at' => $history->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private function availableActions(Order $order, bool $isBuyer, bool $isSeller): array
    {
        if ($isSeller) {
            $actions = [];

            foreach ($order->status->sellerTargets() as $target) {
                $action = $this->actionFor($target);

                if ($action !== null) {
                    $actions[] = $action;
                }
            }

            if ($order->status !== OrderStatus::Rejected && $order->status !== OrderStatus::Cancelled) {
                $actions[] = $order->payment_status === PaymentStatus::Unpaid ? 'mark_paid' : 'mark_unpaid';
            }

            return $actions;
        }

        if ($isBuyer && $order->status->buyerCanCancel()) {
            return ['cancel'];
        }

        return [];
    }

    private function actionFor(OrderStatus $target): ?string
    {
        return match ($target) {
            OrderStatus::Accepted => 'accept',
            OrderStatus::Rejected => 'reject',
            OrderStatus::Processing => 'process',
            OrderStatus::ReadyForPickup => 'ready_for_pickup',
            OrderStatus::Completed => 'complete',
            OrderStatus::Cancelled => 'cancel',
            OrderStatus::Pending => null,
        };
    }
}
