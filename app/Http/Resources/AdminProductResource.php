<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use Illuminate\Http\Request;
use LogicException;

final class AdminProductResource extends AdminResource
{
    /** @return array<string, mixed> */
    protected function payload(Request $request): array
    {
        $product = $this->resource;

        if (! $product instanceof Product) {
            throw new LogicException('Admin product resource requires a product.');
        }

        $category = $product->category;
        $seller = $product->seller;
        $profile = $seller->sellerProfile;

        return [
            'name' => $product->name,
            'id' => $product->id,
            'status' => $product->status->value,
            'status_label' => $product->status->label(),
            'price' => $product->price,
            'unit' => $product->unit,
            'stock' => $product->stock,
            'image_url' => $product->imageUrl(),
            'location' => $product->location,
            'created_at' => $product->created_at?->toIso8601String(),
            'category' => $category instanceof Category
                ? ['id' => $category->id, 'name' => $category->name]
                : null,
            'seller' => [
                'user_id' => $seller->id,
                'seller_name' => $profile instanceof SellerProfile ? $profile->seller_name : $seller->name,
                'contact' => $profile instanceof SellerProfile ? $profile->contact : null,
                'location' => $profile instanceof SellerProfile ? $profile->location : $product->location,
                'status' => $profile instanceof SellerProfile ? $profile->status->value : null,
                'status_label' => $profile instanceof SellerProfile ? $profile->status->label() : null,
            ],
        ];
    }
}
