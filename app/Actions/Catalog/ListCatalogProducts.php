<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Data\CatalogSearchData;
use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class ListCatalogProducts
{
    public const int PER_PAGE = 12;

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function handle(CatalogSearchData $search): LengthAwarePaginator
    {
        $pattern = $search->likePattern();

        return Product::query()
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
            ->where('status', ProductStatus::Active->value)
            ->when($pattern !== null, function (Builder $query) use ($pattern): void {
                $query->where(function (Builder $query) use ($pattern): void {
                    $query->whereLike('name', $pattern, caseSensitive: false)
                        ->orWhereLike('description', $pattern, caseSensitive: false);
                });
            })
            ->with([
                'category:id,name',
                'seller:id',
                'seller.sellerProfile:id,user_id,seller_name',
            ])
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }
}
