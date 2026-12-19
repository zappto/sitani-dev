<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Fortify;

final class AuthenticateUser
{
    public function __invoke(Request $request): ?User
    {
        $guard = Auth::guard((string) config('fortify.guard', 'web'));

        if (! $guard instanceof SessionGuard) {
            return null;
        }

        $provider = $guard->getProvider();

        if (! $provider instanceof EloquentUserProvider) {
            return null;
        }

        $credentials = [
            Fortify::username() => $request->input(Fortify::username()),
            'password' => $request->input('password'),
        ];

        $user = $provider->retrieveByCredentials($credentials);

        if (
            ! $user instanceof User
            || ! $provider->validateCredentials($user, $credentials)
            || ! $user->isActive()
        ) {
            return null;
        }

        $provider->rehashPasswordIfRequired($user, $credentials);

        return $user;
    }
}
