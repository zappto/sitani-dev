<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\CatalogSearchData;
use App\Models\Product;
use App\Support\ProductReviewQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class ListCatalogProducts
{
    public const int PER_PAGE = 12;

    private const string DISTANCE_SQL = 'CASE WHEN products.latitude IS NULL OR products.longitude IS NULL THEN NULL ELSE 6371 * acos(least(1, greatest(-1, sin(radians(?)) * sin(radians(products.latitude)) + cos(radians(?)) * cos(radians(products.latitude)) * cos(radians(products.longitude) - radians(?))))) END as distance_km';

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function handle(CatalogSearchData $search): LengthAwarePaginator
    {
        $pattern = $search->likePattern();
        $latitude = $search->latitude;
        $longitude = $search->longitude;
        $hasLocation = $latitude !== null && $longitude !== null;

        $query = Product::query()
            ->visibleInCatalog()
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
            ]);

        ProductReviewQuery::applySummary($query);

        $query->when($pattern !== null, function (Builder $query) use ($pattern): void {
            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereLike('name', $pattern, caseSensitive: false)
                    ->orWhereLike('description', $pattern, caseSensitive: false);
            });
        })
            ->when($search->categoryId !== null, function (Builder $query) use ($search): void {
                $query->where('products.category_id', $search->categoryId);
            })
            ->when($search->minPrice !== null, function (Builder $query) use ($search): void {
                $query->where('products.price', '>=', $search->minPrice);
            })
            ->when($search->maxPrice !== null, function (Builder $query) use ($search): void {
                $query->where('products.price', '<=', $search->maxPrice);
            })
            ->with([
                'category:id,name',
                'seller:id',
                'seller.sellerProfile:id,user_id,seller_name',
            ]);

        if ($hasLocation) {
            $query->selectRaw(self::DISTANCE_SQL, [$latitude, $latitude, $longitude])
                ->orderByRaw('(products.latitude IS NULL OR products.longitude IS NULL) ASC')
                ->orderByRaw('distance_km ASC NULLS LAST')
                ->orderByDesc('products.created_at')
                ->orderByDesc('products.id');
        } else {
            $query->latest('products.created_at')
                ->orderByDesc('products.id');
        }

        return $query->paginate(self::PER_PAGE)
            ->withQueryString();
    }
}
