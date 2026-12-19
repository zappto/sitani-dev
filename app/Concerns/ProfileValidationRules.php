<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?string $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
            'phone' => $this->phoneRules(),
            'address' => $this->addressRules(),
            'latitude' => $this->latitudeRules(),
            'longitude' => $this->longitudeRules(),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function phoneRules(): array
    {
        return ['nullable', 'string', 'max:30', 'regex:/\A\+?[0-9]{8,15}\z/'];
    }

    /**
     * @return array<int, string>
     */
    protected function addressRules(): array
    {
        return ['nullable', 'string', 'max:255'];
    }

    /**
     * @return array<int, string>
     */
    protected function latitudeRules(): array
    {
        return ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'];
    }

    /**
     * @return array<int, string>
     */
    protected function longitudeRules(): array
    {
        return ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?string $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }
}
