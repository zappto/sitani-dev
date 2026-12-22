<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function moderate(User $actor, Review $review): bool
    {
        return $actor->isAdmin();
    }
}
