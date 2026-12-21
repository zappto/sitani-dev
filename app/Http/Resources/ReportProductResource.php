<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\SellerProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
final class ReportProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource;
        $seller = $product->seller->sellerProfile;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'image_url' => $product->imageUrl(),
            'seller_name' => $seller instanceof SellerProfile ? $seller->seller_name : null,
        ];
    }
}
