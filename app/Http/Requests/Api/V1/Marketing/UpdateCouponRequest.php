<?php

namespace App\Http\Requests\Api\V1\Marketing;

use App\Domain\Enums\CouponType;
use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

class UpdateCouponRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['sometimes', 'string', 'min:2', 'max:64'],
            'type' => ['sometimes', Rule::in(CouponType::values())],
            'value' => ['sometimes', 'numeric', 'min:1'],
            'min_order' => ['sometimes', 'numeric', 'min:0'],
            'max_uses' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'active' => ['sometimes', 'boolean'],
            'is_gift_coupon' => ['sometimes', 'boolean'],
            'gift_weight' => ['sometimes', 'integer', 'min:0', 'max:1000'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
