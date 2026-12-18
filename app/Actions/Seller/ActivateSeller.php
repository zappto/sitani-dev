<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Data\SellerProfileData;
use App\Enums\SellerStatus;
use App\Models\SellerProfile;
use App\Models\User;

final class ActivateSeller
{
    public function handle(User $user, SellerProfileData $data): SellerProfile
    {
        $profile = new SellerProfile([
            'seller_name' => $data->sellerName,
            'description' => $data->description,
            'contact' => $data->contact,
            'location' => $data->location,
            'latitude' => $data->latitude,
            'longitude' => $data->longitude,
        ]);
        $profile->user_id = $user->id;
        $profile->status = SellerStatus::Active;
        $profile->save();

        return $profile;
    }
}
