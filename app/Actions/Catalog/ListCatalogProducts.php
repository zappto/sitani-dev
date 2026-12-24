<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\CatalogSearchData;
use App\Data\CatalogSearchResult;
use App\Models\Product;
use App\Support\GeoBoundingBox;
use App\Support\ProductReviewQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class ListCatalogProducts
{
    public const int PER_PAGE = 12;

    private const string DISTANCE_VALUE_SQL = '6371 * acos(least(1, greatest(-1, sin(radians(?)) * sin(radians(products.latitude)) + cos(radians(?)) * cos(radians(products.latitude)) * cos(radians(products.longitude) - radians(?)))))';

    private const string DISTANCE_SQL = 'CASE WHEN products.latitude IS NULL OR products.longitude IS NULL THEN NULL ELSE '.self::DISTANCE_VALUE_SQL.' END as distance_km';

    public function handle(CatalogSearchData $search): CatalogSearchResult
    {
        $products = $this->paginate($search, $search->hasRadius());

        if ($search->hasRadius() && $products->total() === 0) {
            return new CatalogSearchResult($this->paginate($search, false), true);
        }

        return new CatalogSearchResult($products, false);
    }

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    private function paginate(CatalogSearchData $search, bool $applyRadius): LengthAwarePaginator
    {
        $pattern = $search->likePattern();
        $latitude = $search->latitude;
        $longitude = $search->longitude;
        $radiusKm = $applyRadius ? $search->radiusKm : null;
        $hasLocation = $latitude !== null && $longitude !== null;
        $hasRadius = $hasLocation && $radiusKm !== null;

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

        if ($hasRadius) {
            $box = GeoBoundingBox::around($latitude, $longitude, $radiusKm);

            $query->whereBetween('products.latitude', [$box->minLatitude, $box->maxLatitude])
                ->whereBetween('products.longitude', [$box->minLongitude, $box->maxLongitude])
                ->whereRaw('('.self::DISTANCE_VALUE_SQL.') <= ?', [$latitude, $latitude, $longitude, $radiusKm]);
        }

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
