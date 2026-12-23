<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class CatalogSearchResult
{
    /**
     * @param  LengthAwarePaginator<int, Product>  $products
     */
    public function __construct(
        public LengthAwarePaginator $products,
        public bool $locationFallback,
    ) {}
}
