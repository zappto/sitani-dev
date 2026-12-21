<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\Request;
use LogicException;

final class AdminUserDetailResource extends AdminResource
{
    /** @return array<string, mixed> */
    protected function payload(Request $request): array
    {
        $user = $this->resource;

        if (! $user instanceof User) {
            throw new LogicException('Admin user detail resource requires a user.');
        }

        $profile = $user->sellerProfile;
        $summary = (new AdminUserSummaryResource($user))->resolve($request);

        return [
            ...$summary,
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
