<?php

declare(strict_types=1);

namespace App\Http\Requests\Seller;

use App\Enums\CategoryStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        $product = $this->route('product');

        if ($product instanceof Product) {
            return $user->can('update', $product);
        }

        return $user->can('seller');
    }

    protected function prepareForValidation(): void
    {
        foreach (['category_id', 'name', 'unit', 'location', 'price', 'stock'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => trim($value)]);
            }
        }

        foreach (['description', 'latitude', 'longitude'] as $field) {
            $value = $this->input($field);

            if (! is_string($value)) {
                continue;
            }

            $trimmed = trim($value);

            $this->merge([$field => $trimmed === '' ? null : $trimmed]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $isUpdate = $product instanceof Product;
        $currentCategoryId = $isUpdate ? $product->category_id : null;

        $imageRules = [
            $isUpdate ? 'nullable' : 'required',
            File::image()
                ->types(['image/jpeg', 'image/png', 'image/webp'])
                ->max(2 * 1024)
                ->dimensions(Rule::dimensions()->maxWidth(4096)->maxHeight(4096)),
        ];

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category_id' => [
                'required',
                'uuid',
                Rule::exists('categories', 'id')->where(function (Builder $query) use ($currentCategoryId): void {
                    $query->where('status', CategoryStatus::Active->value);

                    if ($currentCategoryId !== null) {
                        $query->orWhere('id', $currentCategoryId);
                    }
                }),
            ],
            'price' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'unit' => ['required', 'string', 'max:50'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'location' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'image' => $imageRules,
        ];
    }
}
