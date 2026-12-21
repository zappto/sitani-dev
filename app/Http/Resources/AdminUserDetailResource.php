<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * @mixin User
 */
final class AdminUserDetailResource extends AdminUserSummaryResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;
        $profile = $user->sellerProfile;

        return [
            ...parent::toArray($request),
            'phone' => $user->phone,
            'address' => $user->address,
            'latitude' => $user->latitude,
            'longitude' => $user->longitude,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'seller' => $profile instanceof SellerProfile
                ? [
                    'id' => $profile->id,
                    'seller_name' => $profile->seller_name,
                    'description' => $profile->description,
                    'contact' => $profile->contact,
                    'location' => $profile->location,
                    'status' => $profile->status->value,
                    'status_label' => $profile->status->label(),
                ]
                : null,
        ];
    }
}
