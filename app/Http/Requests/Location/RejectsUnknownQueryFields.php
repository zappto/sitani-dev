<?php

declare(strict_types=1);

namespace App\Http\Requests\Location;

use App\Concerns\RejectsUnknownInputFields;
use Illuminate\Validation\Validator;

trait RejectsUnknownQueryFields
{
    use RejectsUnknownInputFields;

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->rejectUnknownInputFields(
                $validator,
                $this->query(),
                array_keys($this->rules()),
            );
        });
    }
}
