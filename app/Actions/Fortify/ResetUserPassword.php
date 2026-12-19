<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Actions\Security\UpdatePassword;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ValidatesFortifyInput;
use App\Models\User;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules, ValidatesFortifyInput;

    public function __construct(
        private readonly UpdatePassword $updatePassword,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function reset(User $user, array $input): void
    {
        $validated = $this->validateFortifyInput($input, [
            'password' => $this->passwordRules(),
        ], ['email', 'token']);
        $this->updatePassword->handle($user, (string) $validated['password']);
    }
}
