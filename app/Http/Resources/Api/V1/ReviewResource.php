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
    public function __construct(
        $resource,
        private readonly bool $includeEditToken = false,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAdminContext = $request->is('api/v1/admin/*') && (bool) $request->user()?->isAdmin();

        $data = [
            'id' => $this->id,
            'productId' => $this->product_id,
            'orderId' => $this->order_id ?? null,
            'orderCode' => $this->order_code ?? '',
            'isOrderReview' => (bool) ($this->order_id || $this->order_code),
            'name' => $this->customer_name,
            'city' => $this->city ?? '',
            'rating' => (int) $this->rating,
            'product' => $this->product_label ?? '',
            'text' => $this->comment,
            'verified' => (bool) $this->is_verified,
            'isApproved' => (bool) $this->is_approved,
            'date' => $this->display_date ?: ($this->created_at?->diffForHumans() ?? ''),
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];

        if ($isAdminContext && ! empty($this->customer_phone)) {
            $data['customerPhone'] = $this->customer_phone;
        }

        if ($this->includeEditToken && ! empty($this->edit_token)) {
            $data['editToken'] = $this->edit_token;
        }

        return $data;
    }
}
