<?php

namespace App\Http\Requests\Api\V1\Orders;

use App\Http\Requests\Api\V1\BaseApiRequest;

class RefuseDeliveryRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'phone' => ['nullable', 'string', 'max:20'],
            'actor' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'يرجى كتابة سبب رفض استلام الطلب',
            'reason.min' => 'يرجى كتابة سبب واضح (5 أحرف على الأقل)',
        ];
    }
}
