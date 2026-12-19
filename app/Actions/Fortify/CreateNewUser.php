<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Concerns\ValidatesFortifyInput;
use App\Data\NewUserData;
use App\Models\User;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules, ValidatesFortifyInput;

    /**
     * @param  array<string, mixed>  $input
     */
    #[\Override]
    public function create(array $input): User
    {
        $validated = $this->validateFortifyInput($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ], ['remember']);
        $data = new NewUserData(
            name: trim((string) $validated['name']),
            email: trim((string) $validated['email']),
            password: (string) $validated['password'],
        );

        return User::create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => $data->password,
        ]);
    }
}
