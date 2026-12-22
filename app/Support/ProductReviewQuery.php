<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ReviewStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ProductReviewQuery
{
    /**
     * @param  Builder<Product>  $query
     */
    public static function applySummary(Builder $query): void
    {
        $visible = static fn (Builder $reviewQuery): Builder => $reviewQuery->where('status', ReviewStatus::Visible->value);

        $query->withAvg(['reviews as rating_average' => $visible], 'rating')
            ->withCount(['reviews as rating_count' => $visible]);
    }

    /**
     * @param  Builder<Product>  $query
     */
    public static function applyDetailRelations(Builder $query): void
    {
        self::applySummary($query);

        $query->with([
            'category:id,name',
            'seller:id',
            'seller.sellerProfile:id,user_id,seller_name,description,contact,location,status',
            'reviews' => static function (HasMany $reviewQuery): void {
                $reviewQuery->where('status', ReviewStatus::Visible->value)
                    ->select(['id', 'product_id', 'rating', 'body', 'created_at'])
                    ->latest('created_at')
                    ->orderByDesc('id')
                    ->limit(5);
            },
        ]);
    }
}
