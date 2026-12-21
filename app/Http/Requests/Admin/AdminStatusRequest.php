<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserStatus;
use Illuminate\Validation\Rule;

abstract class AdminStatusRequest extends AdminFormRequest
{
    /**
     * Aturan status aktif atau ditangguhkan.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([
                    UserStatus::Active->value,
                    UserStatus::Suspended->value,
                ]),
            ],
        ];
    }
}
