<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\Location\RejectsUnknownQueryFields;
use Illuminate\Validation\Rule;

final class AnalyticsRequest extends AdminFormRequest
{
    use RejectsUnknownQueryFields;

    protected function prepareForValidation(): void
    {
        if ($this->query('period') === '') {
            $this->merge(['period' => null]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', 'integer', Rule::in([7, 30, 90])],
        ];
    }
}
