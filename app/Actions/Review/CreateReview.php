<?php

declare(strict_types=1);

namespace App\Actions\Review;

use App\Data\ReviewData;
use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateReview
{
    public function handle(User $buyer, Order $order, ReviewData $data): Review
    {
        return DB::transaction(function () use ($buyer, $order, $data): Review {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->buyer_id !== $buyer->id) {
                throw new AuthorizationException('Anda tidak berwenang mengulas pesanan ini.');
            }

            if ($locked->status !== OrderStatus::Completed) {
                throw ValidationException::withMessages([
                    'order' => __('Ulasan hanya dapat ditulis untuk pesanan yang sudah selesai.'),
                ]);
            }

            if (Review::query()->where('order_id', $locked->id)->exists()) {
                throw ValidationException::withMessages([
                    'order' => __('Ulasan untuk pesanan ini sudah dikirim.'),
                ]);
            }

            $item = $locked->items()
                ->orderBy('created_at')
                ->orderBy('id')
                ->first();

            $review = new Review;
            $review->order_id = $locked->id;
            $review->product_id = $item?->product_id;
            $review->rating = $data->rating;
            $review->body = $data->body;
            $review->status = ReviewStatus::Visible;
            $review->save();

            return $review;
        });
    }
}
