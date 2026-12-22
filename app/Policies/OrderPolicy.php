<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->buyer_id === $user->id || $order->seller_id === $user->id;
    }

    public function viewAsBuyer(User $user, Order $order): bool
    {
        return $order->buyer_id === $user->id;
    }

    public function viewAsSeller(User $user, Order $order): bool
    {
        return $order->seller_id === $user->id;
    }

    public function updateStatus(User $user, Order $order): bool
    {
        return $order->seller_id === $user->id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $order->buyer_id === $user->id || $order->seller_id === $user->id;
    }

    public function cancelAsBuyer(User $user, Order $order): bool
    {
        return $order->buyer_id === $user->id;
    }

    public function updatePaymentStatus(User $user, Order $order): bool
    {
        return $order->seller_id === $user->id;
    }

    public function review(User $user, Order $order): bool
    {
        return $order->buyer_id === $user->id;
    }
}
