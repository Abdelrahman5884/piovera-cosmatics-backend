<?php

namespace App\Http\Requests\Api\V1\Content;

use App\Http\Requests\Api\V1\BaseApiRequest;

class UpdateFaqRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'question' => ['sometimes', 'string', 'min:5', 'max:350'],
            'answer' => ['sometimes', 'string', 'min:5', 'max:3000'],
            'order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
