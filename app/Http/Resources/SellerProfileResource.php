<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SellerProfile;
use App\Support\ReviewSummary;
use App\Support\WhatsAppLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SellerProfile
 */
final class SellerProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var SellerProfile $seller */
        $seller = $this->resource;
        $coordinates = $this->coordinates($request, $seller);

        return [
            'id' => $seller->id,
            'seller_name' => $seller->seller_name,
            'description' => $seller->description,
            'contact' => $seller->contact,
            'location' => $seller->location,
            'whatsapp_url' => WhatsAppLink::build(
                $seller->contact,
                'Halo, saya ingin bertanya tentang produk Anda di SITANI.',
            ),
            ...$coordinates,
            ...ReviewSummary::forSeller($seller->user_id),
            'status' => $seller->status->value,
        ];
    }

    /**
     * @return array{latitude: string|null, longitude: string|null}|array{}
     */
    private function coordinates(Request $request, SellerProfile $seller): array
    {
        if ($request->user()?->id !== $seller->user_id) {
            return [];
        }

        return ['latitude' => $seller->latitude, 'longitude' => $seller->longitude];
    }
}
