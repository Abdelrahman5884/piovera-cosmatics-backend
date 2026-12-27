<?php

namespace App\Http\Requests\Api\V1\Marketing;

use App\Domain\Enums\CouponType;
use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

class StoreCouponRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'min:2', 'max:64'],
            'type' => ['required', Rule::in(CouponType::values())],
            'value' => ['required', 'numeric', 'min:1'],
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'active' => ['nullable', 'boolean'],
            'is_gift_coupon' => ['nullable', 'boolean'],
            'gift_weight' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'expires_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'أدخلي كود الخصم',
            'value.required' => 'أدخلي قيمة الخصم',
        ];
    }
}
