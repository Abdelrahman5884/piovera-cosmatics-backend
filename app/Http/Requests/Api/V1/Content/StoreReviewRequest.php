<?php

namespace App\Http\Requests\Api\V1\Content;

use App\Http\Requests\Api\V1\BaseApiRequest;

class StoreReviewRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'city' => ['nullable', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'product' => ['nullable', 'string', 'max:200'],
            'text' => ['required', 'string', 'min:5', 'max:2000'],
            'verified' => ['nullable', 'boolean'],
            'is_approved' => ['nullable', 'boolean'],
            'date' => ['nullable', 'string', 'max:80'],
        ];
    }
}
