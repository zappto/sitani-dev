<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Data\OrderData;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CreateOrder
{
    public function handle(User $buyer, OrderData $data): Order
    {
        return DB::transaction(function () use ($buyer, $data): Order {
            $existing = $this->findExistingOrder($buyer->id, $data->idempotencyKey);

            if ($existing instanceof Order) {
                return $existing;
            }

            $product = Product::query()
                ->visibleInCatalog()
                ->whereKey($data->productId)
                ->lockForUpdate()
                ->first();

            if (! $product instanceof Product) {
                throw ValidationException::withMessages([
                    'product_id' => __('Produk tidak tersedia untuk dipesan.'),
                ]);
            }

            $existing = $this->findExistingOrder($buyer->id, $data->idempotencyKey);

            if ($existing instanceof Order) {
                return $existing;
            }

            if ($product->stock < $data->quantity) {
                throw ValidationException::withMessages([
                    'quantity' => __(
                        'Stok tidak mencukupi. Tersedia :stock :unit.',
                        ['stock' => $product->stock, 'unit' => $product->unit],
                    ),
                ]);
            }

            $product->stock -= $data->quantity;
            $product->save();

            $subtotal = $product->price * $data->quantity;

            $order = new Order;
            $order->order_number = 'STN-'.Str::upper((string) Str::ulid());
            $order->buyer_id = $buyer->id;
            $order->seller_id = $product->seller_id;
            $order->total_amount = $subtotal;
            $order->status = OrderStatus::Pending;
            $order->payment_status = PaymentStatus::Unpaid;
            $order->notes = $data->notes;
            $order->idempotency_key = $data->idempotencyKey;
            $order->save();

            $item = new OrderItem;
            $item->order_id = $order->id;
            $item->product_id = $product->id;
            $item->product_name = $product->name;
            $item->quantity = $data->quantity;
            $item->unit = $product->unit;
            $item->price = $product->price;
            $item->subtotal = $subtotal;
            $item->save();

            $history = new OrderStatusHistory;
            $history->order_id = $order->id;
            $history->previous_status = null;
            $history->new_status = OrderStatus::Pending;
            $history->changed_by = $buyer->id;
            $history->note = null;
            $history->save();

            if ($product->seller_id !== $buyer->id) {
                $seller = User::query()->findOrFail($product->seller_id);

                Notification::send($seller, new NewOrderNotification(
                    $order->id,
                    $order->order_number,
                    $product->name,
                    $subtotal,
                ));
            }

            return $order;
        });
    }

    private function findExistingOrder(string $buyerId, string $idempotencyKey): ?Order
    {
        return Order::query()
            ->where('buyer_id', $buyerId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }
}
