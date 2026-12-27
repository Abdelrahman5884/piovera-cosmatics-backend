<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $category = $this->relationLoaded('category') ? $this->category : null;

        return [
            'id' => $this->code,
            'numericId' => $this->id,
            'code' => $this->code,
            'slug' => $this->slug,
            'name' => $this->name,
            'englishName' => $this->english_name ?? '',
            'categoryId' => $category?->code,
            'categoryNumericId' => $this->category_id,
            'categoryName' => $category?->name,
            'shortDescription' => $this->short_description ?? '',
            'fullDescription' => $this->full_description ?? '',
            'price' => (float) $this->price,
            'oldPrice' => $this->old_price !== null ? (float) $this->old_price : null,
            'costPrice' => (float) ($this->cost_price ?? 0),
            'stock' => (int) $this->stock,
            'size' => $this->size ?? '',
            'hairType' => $this->hair_type ?? '',
            'ingredients' => $this->ingredients ?? [],
            'usage' => $this->usage_steps ?? [],
            'image' => $this->image ?? '',
            'gallery' => $this->gallery ?? ($this->image ? [$this->image] : []),
            'badge' => $this->badge ?? '',
            'status' => $this->status?->value ?? (string) $this->status,
            'statusLabel' => $this->status?->labelAr(),
            'featured' => (bool) $this->featured,
            'rating' => (float) $this->rating,
            'reviewsCount' => (int) $this->reviews_count,
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }
}
