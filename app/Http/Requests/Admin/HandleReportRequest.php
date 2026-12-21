<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ReportStatus;
use Illuminate\Validation\Rule;

class HandleReportRequest extends AdminFormRequest
{
    protected function prepareForValidation(): void
    {
        $note = $this->input('admin_note');

        if (is_string($note)) {
            $trimmed = trim($note);
            $this->merge(['admin_note' => $trimmed === '' ? null : $trimmed]);
        }
    }

    /** @return array<string, list<mixed>> */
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
