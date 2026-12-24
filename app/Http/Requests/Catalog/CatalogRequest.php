<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalog;

use App\Enums\CategoryStatus;
use App\Http\Requests\Location\RejectsUnknownQueryFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CatalogRequest extends FormRequest
{
    use RejectsUnknownQueryFields;

    private const int MAX_PRICE = 999999999999;

    private const array QUERY_FIELDS = [
        'q',
        'page',
        'category_id',
        'min_price',
        'max_price',
        'address',
        'latitude',
        'longitude',
        'radius_km',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (self::QUERY_FIELDS as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $trimmed = trim($value);
                $normalized[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'category_id' => [
                'nullable',
                'uuid',
                Rule::exists('categories', 'id')->where('status', CategoryStatus::Active->value),
            ],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PRICE],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PRICE],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'radius_km' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('min_price') || $validator->errors()->has('max_price')) {
                    return;
                }

                $minPrice = $this->input('min_price');
                $maxPrice = $this->input('max_price');

                if (is_numeric($minPrice) && is_numeric($maxPrice) && (int) $maxPrice < (int) $minPrice) {
                    $validator->errors()->add('max_price', __('Harga maksimum harus lebih besar dari atau sama dengan harga minimum.'));
                }
            },
            function (Validator $validator): void {
                if ($this->input('radius_km') === null || $validator->errors()->has('radius_km')) {
                    return;
                }

                if ($this->input('latitude') === null || $this->input('longitude') === null) {
                    $validator->errors()->add('radius_km', __('Radius membutuhkan koordinat lokasi.'));
                }
            },
        ];
    }
}
