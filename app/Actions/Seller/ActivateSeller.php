<?php

declare(strict_types=1);

namespace App\Actions\Seller;

use App\Data\SellerProfileData;
use App\Enums\SellerStatus;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ActivateSeller
{
    public function handle(User $user, SellerProfileData $data): SellerProfile
    {
        return DB::transaction(function () use ($user, $data): SellerProfile {
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();
            $existing = $lockedUser->sellerProfile()
                ->lockForUpdate()
                ->first();

            if ($existing instanceof SellerProfile) {
                return $existing;
            }

            $profile = new SellerProfile([
                'seller_name' => $data->sellerName,
                'description' => $data->description,
                'contact' => $data->contact,
                'location' => $data->location,
                'latitude' => $data->latitude,
                'longitude' => $data->longitude,
            ]);
            $profile->user_id = $lockedUser->id;
            $profile->status = SellerStatus::Active;
            $profile->save();

            return $profile;
        });
    }
}
