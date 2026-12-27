<?php

namespace App\Http\Requests\Api\V1\Marketing;

use App\Http\Requests\Api\V1\BaseApiRequest;

class ValidateCouponRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:64'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'يرجى إدخال كود الخصم',
            'subtotal.required' => 'يرجى إرسال قيمة المجموع الفرعي',
        ];
    }
}
