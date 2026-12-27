<?php

namespace App\Http\Requests\Api\V1\Orders;

use App\Http\Requests\Api\V1\BaseApiRequest;

class ConfirmDeliveryRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'note' => ['nullable', 'string', 'max:500'],
            'actor' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
        ];
    }
}
