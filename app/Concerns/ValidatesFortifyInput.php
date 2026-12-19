<?php

declare(strict_types=1);

namespace App\Concerns;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;

trait ValidatesFortifyInput
{
    use RejectsUnknownInputFields;

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $rules
     * @param  list<string>  $additionalAllowedKeys
     * @return array<string, mixed>
     */
    protected function validateFortifyInput(
        array $input,
        array $rules,
        array $additionalAllowedKeys = [],
    ): array {
        $validator = Validator::make($input, $rules);

        $validator->after(function (ValidationValidator $validator) use ($input, $rules, $additionalAllowedKeys): void {
            $this->rejectUnknownInputFields(
                $validator,
                $input,
                [...array_keys($rules), ...$additionalAllowedKeys],
            );
        });

        /** @var array<string, mixed> $validated */
        $validated = $validator->validate();

        return $validated;
    }
}
