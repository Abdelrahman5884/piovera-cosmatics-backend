<?php

namespace App\Http\Resources\Api\V1;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->item_code ?: (string) $this->id,
            'numericId' => $this->id,
            'productId' => $this->product_id,
            'bundleId' => $this->bundle_id,
            'name' => $this->name,
            'price' => (float) $this->unit_price,
            'quantity' => (int) $this->quantity,
            'lineTotal' => (float) $this->line_total,
            'image' => $this->image ?? '',
            'isBundle' => (bool) $this->is_bundle,
            'bundleProductIds' => $this->bundle_product_ids ?? [],
        ];
    }
}
