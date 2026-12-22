<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Review;
use App\Models\SellerProfile;
use Illuminate\Http\Request;
use LogicException;

final class AdminReviewResource extends AdminResource
{
    /** @return array<string, mixed> */
    protected function payload(Request $request): array
    {
        $review = $this->resource;

        if (! $review instanceof Review) {
            throw new LogicException('Admin review resource requires a review.');
        }

        $order = $review->order;
        $buyer = $order->buyer;
        $seller = $order->seller;
        $sellerProfile = $seller->sellerProfile;
        $product = $review->product;

        return [
            'id' => $review->id,
            'rating' => $review->rating,
            'body' => $review->body,
            'status' => $review->status->value,
            'status_label' => $review->status->label(),
            'created_at' => $review->created_at?->toIso8601String(),
            'buyer' => ['name' => $buyer->name],
            'product' => $product !== null
                ? ['id' => $product->id, 'name' => $product->name]
                : null,
            'seller' => $sellerProfile instanceof SellerProfile
                ? ['id' => $seller->id, 'seller_name' => $sellerProfile->seller_name]
                : null,
        ];
    }
}
