<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SellerProfile;
use App\Models\User;

class SellerProfilePolicy
{
    public function update(User $actor, SellerProfile $sellerProfile): bool
    {
        return $sellerProfile->user_id === $actor->id;
    }

    public function manageStatus(User $actor, SellerProfile $sellerProfile): bool
    {
        return $actor->isAdmin();
    }
}
