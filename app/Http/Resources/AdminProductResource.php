<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
final class AdminProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource;
        $category = $product->category;
        $seller = $product->seller;
        $profile = $seller instanceof User ? $seller->sellerProfile : null;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'price' => $product->price,
            'unit' => $product->unit,
            'stock' => $product->stock,
            'status' => $product->status->value,
            'status_label' => $product->status->label(),
            'image_url' => $product->imageUrl(),
            'location' => $product->location,
            'created_at' => $product->created_at?->toIso8601String(),
            'category' => $category instanceof Category
                ? ['id' => $category->id, 'name' => $category->name]
                : null,
            'seller' => $seller instanceof User
                ? [
                    'user_id' => $seller->id,
                    'seller_name' => $profile instanceof SellerProfile ? $profile->seller_name : $seller->name,
                    'contact' => $profile instanceof SellerProfile ? $profile->contact : null,
                    'location' => $profile instanceof SellerProfile ? $profile->location : $product->location,
                    'status' => $profile instanceof SellerProfile ? $profile->status->value : null,
                    'status_label' => $profile instanceof SellerProfile ? $profile->status->label() : null,
                ]
                : null,
        ];
    }
}
