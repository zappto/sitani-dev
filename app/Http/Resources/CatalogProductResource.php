<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
final class CatalogProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource;
        $category = $product->category;
        $sellerProfile = $product->seller->sellerProfile;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'price' => $product->price,
            'unit' => $product->unit,
            'stock' => $product->stock,
            'is_orderable' => $product->isOrderable(),
            'image_url' => $product->imageUrl(),
            'location' => $product->location,
            'category' => $category instanceof Category
                ? ['id' => $category->id, 'name' => $category->name]
                : null,
            'seller_name' => $sellerProfile?->seller_name,
        ];
    }
}
