<?php

namespace App\Models;

use App\Domain\Enums\CouponType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Coupon extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'type',
        'value',
        'min_order',
        'max_uses',
        'usage_count',
        'active',
        'is_gift_coupon',
        'gift_weight',
        'expires_at',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'float',
            'min_order' => 'float',
            'max_uses' => 'integer',
            'usage_count' => 'integer',
            'active' => 'boolean',
            'is_gift_coupon' => 'boolean',
            'gift_weight' => 'integer',
            'expires_at' => 'date',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isExpired(): bool
    {
        if (! $this->expires_at) {
            return false;
        }

        return $this->expires_at->copy()->endOfDay()->isPast();
    }

    public function hasReachedMaxUses(): bool
    {
        return $this->max_uses !== null && $this->usage_count >= $this->max_uses;
    }

    public function scopeActiveGiftCoupons(Builder $query): Builder
    {
        return $query->where('is_gift_coupon', true)
            ->where('active', true)
            ->where('gift_weight', '>', 0);
    }
}
