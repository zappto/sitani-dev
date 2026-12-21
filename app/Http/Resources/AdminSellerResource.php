<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SellerProfile
 */
final class AdminSellerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var SellerProfile $seller */
        $seller = $this->resource;
        /** @var User $user */
        $user = $seller->user;

        return [
            'id' => $seller->id,
            'user_id' => $seller->user_id,
            'seller_name' => $seller->seller_name,
            'description' => $seller->description,
            'contact' => $seller->contact,
            'location' => $seller->location,
            'status' => $seller->status->value,
            'status_label' => $seller->status->label(),
            'created_at' => $seller->created_at?->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status->value,
                'status_label' => $user->status->label(),
            ],
        ];
    }
}
