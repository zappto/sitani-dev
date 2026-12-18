<?php

declare(strict_types=1);

namespace App\Http\Requests\Location;

use Illuminate\Validation\Validator;

trait RejectsUnknownQueryFields
{
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $allowed = array_keys($this->rules());

            foreach (array_keys($this->query()) as $key) {
                $field = (string) $key;

                if (in_array($field, $allowed, true)) {
                    continue;
                }

                $validator->errors()->add($field, __('validation.prohibited', [
                    'attribute' => str_replace('_', ' ', $field),
                ]));
            }
        });
    }
}
