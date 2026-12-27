<?php

namespace App\Http\Requests\Api\V1\Content;

use App\Http\Requests\Api\V1\BaseApiRequest;

class StoreFaqRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'min:5', 'max:350'],
            'answer' => ['required', 'string', 'min:5', 'max:3000'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
