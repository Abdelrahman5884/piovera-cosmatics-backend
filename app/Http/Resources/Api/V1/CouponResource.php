<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Coupon
 */
class CouponResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'type' => $this->type?->value ?? (string) $this->type,
            'value' => (float) $this->value,
            'minOrder' => (float) $this->min_order,
            'maxUses' => $this->max_uses !== null ? (int) $this->max_uses : null,
            'usageCount' => (int) $this->usage_count,
            'active' => (bool) $this->active,
            'isExpired' => $this->isExpired(),
            'isGiftCoupon' => (bool) $this->is_gift_coupon,
            'giftWeight' => (int) $this->gift_weight,
            'expiresAt' => $this->expires_at?->format('Y-m-d') ?? '',
            'description' => $this->description ?? '',
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}
