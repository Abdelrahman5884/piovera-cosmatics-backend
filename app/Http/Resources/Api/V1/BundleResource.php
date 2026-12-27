<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Bundle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Bundle
 */
class BundleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $productsLoaded = $this->relationLoaded('products');
        $productCodes = $productsLoaded ? $this->products->pluck('code')->values()->all() : [];
        $productNumericIds = $productsLoaded ? $this->products->pluck('id')->values()->all() : [];

        return [
            'id' => $this->code,
            'numericId' => $this->id,
            'code' => $this->code,
            'slug' => $this->slug,
            'name' => $this->name,
            'subtitle' => $this->subtitle ?? '',
            'description' => $this->description ?? '',
            'productIds' => $productCodes,
            'productNumericIds' => $productNumericIds,
            'products' => $productsLoaded
                ? $this->products->map(static fn ($product): array => [
                    'id' => $product->code,
                    'numericId' => $product->id,
                    'name' => $product->name,
                    'price' => (float) $product->price,
                    'size' => $product->size,
                    'image' => $product->image,
                    'quantity' => (int) ($product->pivot->quantity ?? 1),
                ])->values()->all()
                : [],
            'price' => (float) $this->price,
            'oldPrice' => $this->old_price !== null ? (float) $this->old_price : null,
            'savings' => $this->old_price !== null ? max(0.0, round((float) $this->old_price - (float) $this->price, 2)) : 0.0,
            'badge' => $this->badge ?? '',
            'highlight' => (bool) $this->highlight,
            'isActive' => (bool) $this->is_active,
            'order' => (int) $this->sort_order,
            'image' => $this->image ?? '',
        ];
    }
}
