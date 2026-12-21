<?php

declare(strict_types=1);

namespace App\Actions\Order;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateOrderPaymentStatus
{
    public function handle(Order $order, PaymentStatus $status): void
    {
        DB::transaction(function () use ($order, $status): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status === OrderStatus::Rejected || $lockedOrder->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'payment_status' => __('Status pembayaran tidak dapat diubah untuk pesanan yang ditolak atau dibatalkan.'),
                ]);
            }

            $lockedOrder->payment_status = $status;
            $lockedOrder->save();
        });
    }
}
