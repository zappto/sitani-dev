<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\Location\RejectsUnknownQueryFields;

class AdminListRequest extends AdminFormRequest
{
    use RejectsUnknownQueryFields;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
