<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HandleReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $note = $this->input('admin_note');

        if (is_string($note)) {
            $trimmed = trim($note);
            $this->merge(['admin_note' => $trimmed === '' ? null : $trimmed]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in(array_map(
                    static fn (ReportStatus $status): string => $status->value,
                    ReportStatus::adminTargets(),
                )),
            ],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
