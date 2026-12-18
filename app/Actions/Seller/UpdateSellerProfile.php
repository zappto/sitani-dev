<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Data\SellerProfileData;
use App\Models\SellerProfile;

final class UpdateSellerProfile
{
    public function handle(SellerProfile $profile, SellerProfileData $data): void
    {
        $profile->fill([
            'seller_name' => $data->sellerName,
            'description' => $data->description,
            'contact' => $data->contact,
            'location' => $data->location,
            'latitude' => $data->latitude,
            'longitude' => $data->longitude,
        ]);
        $profile->save();
    }
}
