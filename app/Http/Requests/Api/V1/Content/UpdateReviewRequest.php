<?php

namespace App\Http\Requests\Api\V1\Content;

use App\Http\Requests\Api\V1\BaseApiRequest;

class UpdateReviewRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:2', 'max:150'],
            'city' => ['sometimes', 'nullable', 'string', 'max:120'],
            'rating' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'product' => ['sometimes', 'nullable', 'string', 'max:200'],
            'text' => ['sometimes', 'string', 'min:5', 'max:2000'],
            'verified' => ['sometimes', 'boolean'],
            'is_approved' => ['sometimes', 'boolean'],
            'date' => ['sometimes', 'nullable', 'string', 'max:80'],
        ];
    }
}
