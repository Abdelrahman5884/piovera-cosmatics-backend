<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Http\Requests\Api\V1\BaseApiRequest;

class UpdateBundleRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:2', 'max:220'],
            'subtitle' => ['sometimes', 'nullable', 'string', 'max:300'],
            'description' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'price' => ['sometimes', 'numeric', 'min:1'],
            'old_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'badge' => ['sometimes', 'nullable', 'string', 'max:120'],
            'highlight' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'image' => ['sometimes', 'nullable', 'string'],
            'image_file' => ['sometimes', 'nullable', 'image', 'max:5120'],
            'product_ids' => ['sometimes', 'array', 'min:1'],
            'product_ids.*' => ['required'],
        ];
    }
}
