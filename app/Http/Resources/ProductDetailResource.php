<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Support\ReviewSummary;
use App\Support\WhatsAppLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
final class ProductDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource;
        $category = $product->category;
        $seller = $product->seller->sellerProfile;
        $viewer = $request->user();
        $categoryPayload = $category instanceof Category
            ? ['id' => $category->id, 'name' => $category->name]
            : null;
        $reviews = $product->relationLoaded('reviews')
            ? ReviewResource::collection($product->reviews)->resolve($request)
            : [];

        return [
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'unit' => $product->unit,
            'stock' => $product->stock,
            'is_orderable' => $product->isOrderable(),
            'can_report' => $viewer instanceof User && $viewer->id !== $product->seller_id,
            'image_url' => $product->imageUrl(),
            'location' => $product->location,
            'category' => $categoryPayload,
            'rating_average' => $product->ratingAverage(),
            'rating_count' => $product->ratingCount(),
            'reviews' => $reviews,
            'seller' => $seller instanceof SellerProfile
                ? [
                    'id' => $seller->id,
                    'seller_name' => $seller->seller_name,
                    'description' => $seller->description,
                    'contact' => $seller->contact,
                    'location' => $seller->location,
                    'profile_url' => route('sellers.show', $seller),
                    'whatsapp_url' => WhatsAppLink::build(
                        $seller->contact,
                        "Halo, saya ingin bertanya tentang {$product->name} di SITANI.",
                    ),
                    ...ReviewSummary::forSeller($seller->user_id),
                ]
                : null,
        ];
    }
}
