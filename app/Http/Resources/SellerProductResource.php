<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
final class SellerProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'category_id' => $product->category_id,
            'price' => $product->price,
            'unit' => $product->unit,
            'stock' => $product->stock,
            'location' => $product->location,
            'latitude' => $product->latitude,
            'longitude' => $product->longitude,
            'image_url' => $product->imageUrl(),
            'status' => $product->status->value,
        ];
    }
}
