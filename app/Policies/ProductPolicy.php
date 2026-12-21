<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function update(User $user, Product $product): bool
    {
        return $product->seller_id === $user->id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $product->seller_id === $user->id;
    }

    public function report(User $user, Product $product): bool
    {
        return $product->seller_id !== $user->id;
    }

    public function moderate(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }
}
