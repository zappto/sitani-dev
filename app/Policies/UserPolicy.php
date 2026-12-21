<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function view(User $actor, User $target): bool
    {
        return $actor->is($target);
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->is($target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->is($target);
    }

    public function manageStatus(User $actor, User $target): bool
    {
        return $actor->isAdmin() && ! $actor->is($target);
    }
}
