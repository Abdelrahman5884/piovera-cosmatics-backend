<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Domain\Enums\ProductStatus;
use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:200'],
            'english_name' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'full_description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:1'],
            'old_price' => ['nullable', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'size' => ['nullable', 'string', 'max:80'],
            'hair_type' => ['nullable', 'string', 'max:255'],
            'ingredients' => ['nullable'],
            'usage' => ['nullable'],
            'image' => ['nullable', 'string'],
            'image_file' => ['nullable', 'image', 'max:5120'],
            'gallery' => ['nullable', 'array'],
            'gallery.*' => ['string'],
            'badge' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(ProductStatus::values())],
            'featured' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'يرجى إدخال اسم المنتج',
            'price.required' => 'يرجى إدخال سعر المنتج',
            'price.min' => 'السعر يجب أن يكون أكبر من صفر',
        ];
    }
}
