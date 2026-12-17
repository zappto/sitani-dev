<?php

declare(strict_types=1);

namespace App\Actions\Profile;

use App\Data\UpdateProfileData;
use App\Models\User;

final class UpdateProfile
{
    public function handle(User $user, UpdateProfileData $data): void
    {
        $user->fill([
            'name' => $data->name,
            'email' => $data->email,
            'phone' => $data->phone,
            'address' => $data->address,
            'latitude' => $data->latitude,
            'longitude' => $data->longitude,
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
    }
}
