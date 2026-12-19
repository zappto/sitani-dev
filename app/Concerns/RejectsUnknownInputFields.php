<?php

declare(strict_types=1);

namespace App\Concerns;

use Illuminate\Support\Arr;
use Illuminate\Validation\Validator as ValidationValidator;

trait RejectsUnknownInputFields
{
    /**
     * @param  array<string, mixed>  $input
     * @param  list<string>  $allowedFields
     * @param  list<string>  $ignoredFields
     */
    protected function rejectUnknownInputFields(
        ValidationValidator $validator,
        array $input,
        array $allowedFields,
        array $ignoredFields = [],
    ): void {
        $filtered = Arr::except($input, ['_token', '_method', ...$ignoredFields]);

        foreach (array_keys($filtered) as $key) {
            $field = (string) $key;
            $confirmationField = str_ends_with($field, '_confirmation')
                ? substr($field, 0, -13)
                : null;

            if (in_array($field, $allowedFields, true)
                || ($confirmationField !== null && in_array($confirmationField, $allowedFields, true))) {
                continue;
            }

            $validator->errors()->add($field, __('validation.prohibited', [
                'attribute' => str_replace('_', ' ', $field),
            ]));
        }
    }
}
