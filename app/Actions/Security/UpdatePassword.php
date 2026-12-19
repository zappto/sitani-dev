<?php

declare(strict_types=1);

namespace App\Actions\Security;

use App\Models\User;

final class UpdatePassword
{
    public function handle(User $user, string $password): void
    {
        $user->password = $password;
        $user->save();
    }
}
