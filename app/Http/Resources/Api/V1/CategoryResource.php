<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->code,
            'numericId' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description ?? '',
            'order' => (int) $this->sort_order,
            'visible' => (bool) $this->visible,
            'productsCount' => $this->whenCounted('products', fn () => (int) $this->products_count),
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}
