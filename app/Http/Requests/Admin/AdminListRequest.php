<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\Location\RejectsUnknownQueryFields;
use Illuminate\Foundation\Http\FormRequest;

class AdminListRequest extends FormRequest
{
    use RejectsUnknownQueryFields;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $page = $this->query('page');

        if (is_string($page)) {
            $trimmed = trim($page);
            $this->merge(['page' => $trimmed === '' ? null : $trimmed]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
