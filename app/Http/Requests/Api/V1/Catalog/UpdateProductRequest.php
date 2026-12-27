<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Domain\Enums\ProductStatus;
use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'min:2', 'max:200'],
            'english_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'category_id' => ['sometimes', 'nullable'],
            'short_description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'full_description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'price' => ['sometimes', 'numeric', 'min:1'],
            'old_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'cost_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'size' => ['sometimes', 'nullable', 'string', 'max:80'],
            'hair_type' => ['sometimes', 'nullable', 'string', 'max:255'],
            'ingredients' => ['sometimes', 'nullable'],
            'usage' => ['sometimes', 'nullable'],
            'image' => ['sometimes', 'nullable', 'string'],
            'image_file' => ['sometimes', 'nullable', 'image', 'max:5120'],
            'gallery' => ['sometimes', 'nullable', 'array'],
            'gallery.*' => ['string'],
            'badge' => ['sometimes', 'nullable', 'string', 'max:120'],
            'status' => ['sometimes', Rule::in(ProductStatus::values())],
            'featured' => ['sometimes', 'boolean'],
        ];
    }
}
