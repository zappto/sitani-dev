<?php

declare(strict_types=1);

namespace App\Actions\Recommendations;

use App\Enums\OrderStatus;
use App\Models\Product;
use App\Support\ProductReviewQuery;
use Illuminate\Database\Eloquent\Collection;

final class RecommendProducts
{
    public const int DEFAULT_LIMIT = 4;

    private const int MAX_LIMIT = 12;

    /**
     * @return Collection<int, Product>
     */
    public function handle(Product $product, int $limit = self::DEFAULT_LIMIT): Collection
    {
        if ($limit < 1) {
            return new Collection;
        }

        $limit = min($limit, self::MAX_LIMIT);

        $query = Product::query()
            ->visibleInCatalog()
            ->where('products.id', '!=', $product->id)
            ->where('products.stock', '>', 0)
            ->select([
                'id',
                'seller_id',
                'category_id',
                'name',
                'price',
                'unit',
                'stock',
                'image',
                'location',
                'status',
                'created_at',
            ])
            ->selectRaw(
                'COALESCE((SELECT SUM(order_items.quantity) FROM order_items INNER JOIN orders ON orders.id = order_items.order_id WHERE order_items.product_id = products.id AND orders.status = ?), 0) as completed_sold_quantity',
                [OrderStatus::Completed->value],
            )
            ->with([
                'category:id,name',
                'seller:id',
                'seller.sellerProfile:id,user_id,seller_name',
            ]);

        ProductReviewQuery::applySummary($query);

        if ($product->category_id !== null) {
            $query->orderByRaw('CASE WHEN products.category_id = ? THEN 0 ELSE 1 END', [$product->category_id]);
        }

        return $query
            ->orderByRaw('completed_sold_quantity DESC')
            ->orderByRaw('rating_average DESC NULLS LAST')
            ->orderByDesc('products.created_at')
            ->orderByDesc('products.id')
            ->limit($limit)
            ->get();
    }
}
