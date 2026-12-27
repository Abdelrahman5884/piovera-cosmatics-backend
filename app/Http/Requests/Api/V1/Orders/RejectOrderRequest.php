<?php

namespace App\Http\Requests\Api\V1\Orders;

use App\Http\Requests\Api\V1\BaseApiRequest;

class RejectOrderRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:6', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'يرجى كتابة سبب واضح للرفض (يظهر للعميلة في صفحة التتبع)',
            'reason.min' => 'يرجى كتابة سبب واضح للرفض (6 أحرف على الأقل)',
        ];
    }
}
