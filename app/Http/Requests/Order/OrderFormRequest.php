<?php

declare(strict_types=1);

namespace App\Http\Requests\Order;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

abstract class OrderFormRequest extends FormRequest
{
    protected const ?string AUTHORIZE_ACTION = null;

    /**
     * @var list<string>
     */
    protected const array TRIM_FIELDS = [];

    /**
     * @var list<string>
     */
    protected const array NULLABLE_FIELDS = [];

    /**
     * @return array<string, mixed>
     */
    abstract public function rules(): array;

    public function authorize(): bool
    {
        $ability = static::AUTHORIZE_ACTION;

        if ($ability === null) {
            return $this->user() instanceof User;
        }

        $user = $this->user();
        $order = $this->route('order');

        return $user instanceof User
            && $order instanceof Order
            && $user->can($ability, $order);
    }

    protected function prepareForValidation(): void
    {
        foreach (static::TRIM_FIELDS as $field) {
            $this->trimField($field);
        }

        foreach (static::NULLABLE_FIELDS as $field) {
            $this->trimNullableField($field);
        }
    }

    private function trimField(string $field): void
    {
        $value = $this->input($field);

        if (is_string($value)) {
            $this->merge([$field => trim($value)]);
        }
    }

    private function trimNullableField(string $field): void
    {
        $value = $this->input($field);

        if (is_string($value)) {
            $trimmed = trim($value);
            $this->merge([$field => $trimmed === '' ? null : $trimmed]);
        }
    }
}
