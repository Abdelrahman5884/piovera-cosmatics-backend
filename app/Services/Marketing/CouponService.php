<?php

namespace App\Services\Marketing;

use App\Domain\Enums\ActivityEntity;
use App\Domain\Enums\CouponType;
use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Exceptions\InvalidCouponException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\DTOs\Audit\ActivityLogDTO;
use App\DTOs\Marketing\CouponDTO;
use App\Models\Coupon;
use App\Repositories\Contracts\CouponRepositoryInterface;
use App\Services\Audit\ActivityLogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CouponService
{
    public function __construct(
        private readonly CouponRepositoryInterface $coupons,
        private readonly ActivityLogService $activityLog,
    ) {
    }

    /**
     * @return Collection<int, Coupon>
     */
    public function list(): Collection
    {
        return $this->coupons->allLatest();
    }

    public function findOrFail(int|string $identifier): Coupon
    {
        $coupon = $this->coupons->findByIdentifier($identifier);
        if (! $coupon) {
            throw new ResourceNotFoundException('كود الخصم غير موجود');
        }

        return $coupon;
    }

    /**
     * Validate a coupon code and calculate its discount without throwing for public validation endpoints.
     *
     * @return array{valid: bool, message: string, discount: float, coupon: ?Coupon}
     */
    public function evaluate(string $rawCode, float $subtotal): array
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return [
                'valid' => false,
                'message' => 'يرجى إدخال كود الخصم',
                'discount' => 0.0,
                'coupon' => null,
            ];
        }

        $coupon = $this->coupons->findByCode($code);
        if (! $coupon) {
            return [
                'valid' => false,
                'message' => 'كود الخصم غير صحيح',
                'discount' => 0.0,
                'coupon' => null,
            ];
        }

        if (! $coupon->active) {
            return [
                'valid' => false,
                'message' => 'هذا الكود غير مفعل حالياً',
                'discount' => 0.0,
                'coupon' => null,
            ];
        }

        if ($coupon->isExpired()) {
            return [
                'valid' => false,
                'message' => 'انتهت صلاحية كود الخصم',
                'discount' => 0.0,
                'coupon' => null,
            ];
        }

        if ($coupon->hasReachedMaxUses()) {
            return [
                'valid' => false,
                'message' => 'تم الوصول للحد الأقصى لاستخدام كود الخصم',
                'discount' => 0.0,
                'coupon' => null,
            ];
        }

        if ($coupon->min_order > 0 && $subtotal < $coupon->min_order) {
            return [
                'valid' => false,
                'message' => sprintf('الحد الأدنى لاستخدام هذا الكود هو %s ج.م', number_format($coupon->min_order, 0, '.', '')),
                'discount' => 0.0,
                'coupon' => null,
            ];
        }

        $discount = $this->calculateDiscount($coupon, $subtotal);

        $message = $coupon->type === CouponType::PERCENT
            ? sprintf('تم تطبيق خصم %s%% (%s ج.م)', $coupon->value, $discount)
            : sprintf('تم تطبيق خصم فوري بقيمة %s ج.م', $discount);

        return [
            'valid' => true,
            'message' => $message,
            'discount' => $discount,
            'coupon' => $coupon,
        ];
    }

    /**
     * Validate a coupon strictly during order placement.
     *
     * @return array{coupon: Coupon, discount: float}
     */
    public function validateOrFail(string $rawCode, float $subtotal): array
    {
        $result = $this->evaluate($rawCode, $subtotal);
        if (! $result['valid'] || ! $result['coupon']) {
            throw new InvalidCouponException($result['message']);
        }

        return [
            'coupon' => $result['coupon'],
            'discount' => $result['discount'],
        ];
    }

    public function calculateDiscount(Coupon $coupon, float $subtotal): float
    {
        if ($coupon->type === CouponType::PERCENT) {
            return (float) round(($subtotal * $coupon->value) / 100);
        }

        return (float) min($subtotal, max(0.0, $coupon->value));
    }

    /**
     * Weighted random reward for the storefront Surprise Gift Box.
     *
     * @return array{coupon: Coupon, expiresAtTimestamp: int, title: string, subtitle: string, badge: string, vip: bool}
     */
    public function unboxGiftReward(): array
    {
        $giftCoupons = $this->coupons->getActiveGiftCoupons()
            ->filter(fn (Coupon $c) => ! $c->isExpired() && ! $c->hasReachedMaxUses())
            ->values();

        if ($giftCoupons->isEmpty()) {
            throw new BusinessRuleException('لا توجد هدايا كوبونات متاحة حالياً', 'NO_GIFT_COUPONS_AVAILABLE');
        }

        $totalWeight = (int) $giftCoupons->sum('gift_weight');
        $roll = random_int(1, max(1, $totalWeight));
        $selected = $giftCoupons->first();

        foreach ($giftCoupons as $coupon) {
            $roll -= max(1, (int) $coupon->gift_weight);
            if ($roll <= 0) {
                $selected = $coupon;
                break;
            }
        }

        $percent = (int) round($selected->value);
        $isVip = $percent >= 25;

        return [
            'coupon' => $selected,
            'expiresAtTimestamp' => now()->addMinutes(30)->getTimestampMs(),
            'badge' => $isVip ? "{$percent}% VIP" : "{$percent}%",
            'vip' => $isVip,
            'title' => match (true) {
                $percent >= 25 => 'الجائزة الكبرى!',
                $percent >= 20 => 'خصم VIP فاخر!',
                $percent >= 15 => 'هدية رائعة لكِ!',
                default => 'خصم ترحيبي مميز!',
            },
            'subtitle' => $selected->description ?: sprintf('خصم %d%% فوري على جميع منتجات وباقات PIOVERA', $percent),
        ];
    }

    public function create(CouponDTO $dto): Coupon
    {
        return DB::transaction(function () use ($dto): Coupon {
            $code = strtoupper(trim((string) $dto->code));
            if ($this->coupons->findByCode($code)) {
                throw new BusinessRuleException('كود الخصم مستخدم بالفعل', 'DUPLICATE_COUPON_CODE');
            }

            $type = $dto->type ?? CouponType::PERCENT;
            if ($type === CouponType::PERCENT && ($dto->value === null || $dto->value <= 0 || $dto->value > 100)) {
                throw new BusinessRuleException('نسبة الخصم يجب أن تكون بين 1 و 100%', 'INVALID_COUPON_PERCENT');
            }

            $coupon = $this->coupons->create([
                'code' => $code,
                'type' => $type,
                'value' => $dto->value ?? 0,
                'min_order' => $dto->minOrder ?? 0,
                'max_uses' => $dto->maxUses,
                'usage_count' => 0,
                'active' => $dto->active ?? true,
                'is_gift_coupon' => $dto->isGiftCoupon ?? false,
                'gift_weight' => $dto->giftWeight ?? 0,
                'expires_at' => $dto->expiresAt,
                'description' => $dto->description ?? '',
            ]);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::COUPON,
                action: 'إنشاء كود خصم',
                summary: sprintf('تم إنشاء كود الخصم %s', $coupon->code),
                entityId: (string) $coupon->id,
                newValue: $coupon->type === CouponType::PERCENT ? "{$coupon->value}%" : "{$coupon->value} ج.م",
            ));

            return $coupon;
        });
    }

    public function update(int|string $identifier, CouponDTO $dto): Coupon
    {
        return DB::transaction(function () use ($identifier, $dto): Coupon {
            $coupon = $this->findOrFail($identifier);
            $oldActive = $coupon->active;

            $attributes = [];
            if ($dto->code !== null && $dto->code !== '' && $dto->code !== $coupon->code) {
                if ($this->coupons->findByCode($dto->code)) {
                    throw new BusinessRuleException('كود الخصم مستخدم بالفعل', 'DUPLICATE_COUPON_CODE');
                }
                $attributes['code'] = $dto->code;
            }
            if ($dto->type !== null) {
                $attributes['type'] = $dto->type;
            }
            if ($dto->value !== null) {
                $attributes['value'] = $dto->value;
            }
            if ($dto->minOrder !== null) {
                $attributes['min_order'] = $dto->minOrder;
            }
            if ($dto->hasMaxUses) {
                $attributes['max_uses'] = $dto->maxUses;
            }
            if ($dto->active !== null) {
                $attributes['active'] = $dto->active;
            }
            if ($dto->isGiftCoupon !== null) {
                $attributes['is_gift_coupon'] = $dto->isGiftCoupon;
            }
            if ($dto->giftWeight !== null) {
                $attributes['gift_weight'] = $dto->giftWeight;
            }
            if ($dto->hasExpiresAt) {
                $attributes['expires_at'] = $dto->expiresAt;
            }
            if ($dto->description !== null) {
                $attributes['description'] = $dto->description;
            }

            $updated = $this->coupons->update($coupon, $attributes);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::COUPON,
                action: 'تحديث كود خصم',
                summary: sprintf('تم تعديل الكود %s', $updated->code),
                entityId: (string) $updated->id,
                oldValue: $oldActive ? 'مفعل' : 'متوقف',
                newValue: $updated->active ? 'مفعل' : 'متوقف',
            ));

            return $updated;
        });
    }

    public function delete(int|string $identifier): void
    {
        DB::transaction(function () use ($identifier): void {
            $coupon = $this->findOrFail($identifier);
            $code = $coupon->code;
            $id = (string) $coupon->id;

            $this->coupons->delete($coupon);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::COUPON,
                action: 'حذف كود خصم',
                summary: sprintf('تم حذف كود الخصم %s', $code),
                entityId: $id,
                oldValue: $code,
            ));
        });
    }

    public function incrementUsage(Coupon $coupon): void
    {
        $this->coupons->incrementUsage($coupon);
    }
}
