<?php

declare(strict_types=1);

namespace App\Http\Requests\Seller;

use App\Enums\SalesPeriod;
use App\Http\Requests\Location\RejectsUnknownQueryFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SellerReportRequest extends FormRequest
{
    use RejectsUnknownQueryFields;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $period = $this->query('period');

        if (is_string($period)) {
            $trimmed = trim($period);

            $this->merge(['period' => $trimmed === '' ? null : $trimmed]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::enum(SalesPeriod::class)],
        ];
    }
}
