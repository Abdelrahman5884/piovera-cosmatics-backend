<?php

namespace App\Http\Requests\Api\V1\Catalog;

use App\Domain\Enums\ProductStatus;
use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

class UpdateProductStatusRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(ProductStatus::values())],
        ];
    }
}
