<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'productId' => $this->product_id,
            'name' => $this->customer_name,
            'city' => $this->city ?? '',
            'rating' => (int) $this->rating,
            'product' => $this->product_label ?? '',
            'text' => $this->comment,
            'verified' => (bool) $this->is_verified,
            'isApproved' => (bool) $this->is_approved,
            'date' => $this->display_date ?: ($this->created_at?->diffForHumans() ?? ''),
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}
