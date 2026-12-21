<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\SellerProfile;
use Illuminate\Http\Request;
use LogicException;

final class AdminSellerResource extends AdminResource
{
    /** @return array<string, mixed> */
    protected function payload(Request $request): array
    {
        $seller = $this->resource;

        if (! $seller instanceof SellerProfile) {
            throw new LogicException('Admin seller resource requires a seller profile.');
        }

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
