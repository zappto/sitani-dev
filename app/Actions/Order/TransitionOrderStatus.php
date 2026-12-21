<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderStatusChangedNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

final class TransitionOrderStatus
{
    public function handle(Order $order, OrderStatus $target, User $actor): void
    {
        DB::transaction(function () use ($order, $target, $actor): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $isSeller = $lockedOrder->seller_id === $actor->id;
            $isBuyer = $lockedOrder->buyer_id === $actor->id;

            if (! $isSeller && ! $isBuyer) {
                throw new AuthorizationException('Anda tidak berwenang mengubah pesanan ini.');
            }

            $current = $lockedOrder->status;

            if ($isSeller) {
                $isAllowed = in_array($target, $current->sellerTargets(), true);
            } else {
                $isAllowed = $target === OrderStatus::Cancelled && $current->buyerCanCancel();
            }

            if (! $isAllowed) {
                throw ValidationException::withMessages([
                    'status' => __('Status pesanan tidak dapat diubah ke status yang dipilih.'),
                ]);
            }

            $lockedOrder->status = $target;
            $lockedOrder->save();

            $history = new OrderStatusHistory;
            $history->order_id = $lockedOrder->id;
            $history->previous_status = $current;
            $history->new_status = $target;
            $history->changed_by = $actor->id;
            $history->note = null;
            $history->save();

            if ($target === OrderStatus::Rejected || $target === OrderStatus::Cancelled) {
                $this->restoreStock($lockedOrder);
            }

            $recipientId = $isSeller ? $lockedOrder->buyer_id : $lockedOrder->seller_id;

            if ($recipientId !== $actor->id) {
                $recipient = User::query()->findOrFail($recipientId);
                $notification = $isSeller
                    ? OrderStatusChangedNotification::forBuyer(
                        $lockedOrder->id,
                        $lockedOrder->order_number,
                        $target,
                    )
                    : OrderStatusChangedNotification::forSeller(
                        $lockedOrder->id,
                        $lockedOrder->order_number,
                        $target,
                    );

                Notification::send($recipient, $notification);
            }
        });
    }

    private function restoreStock(Order $order): void
    {
        $items = $order->items()->get();

        foreach ($items as $item) {
            if ($item->product_id === null) {
                continue;
            }

            $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();

            if ($product instanceof Product) {
                $product->increment('stock', $item->quantity);
            }
        }
    }
}
