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
use App\Repositories\Contracts\SettingRepositoryInterface;
use App\Services\Audit\ActivityLogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CouponService
{
    public function __construct(
        private readonly CouponRepositoryInterface $coupons,
        private readonly SettingRepositoryInterface $settings,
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
     * Dynamic reward for the storefront Surprise Gift Box based on Super Admin gift_box settings.
     *
     * @return array{coupon: Coupon, expiresAtTimestamp: int, title: string, subtitle: string, badge: string, vip: bool}
     */
    public function unboxGiftReward(): array
    {
        $enabled = (bool) $this->settings->getValue('gift_box_enabled', true);
        if (! $enabled) {
            throw new BusinessRuleException('صندوق الهدايا غير متاح حالياً', 'GIFT_BOX_DISABLED');
        }

        $mode = (string) $this->settings->getValue('gift_box_mode', 'range');
        $minPercent = max(1, min(90, (int) $this->settings->getValue('gift_box_min_percent', 10)));
        $maxPercent = max($minPercent, min(90, (int) $this->settings->getValue('gift_box_max_percent', 25)));
        $fixedPercent = max(1, min(90, (int) $this->settings->getValue('gift_box_fixed_percent', 15)));
        $validityMinutes = max(1, min(10080, (int) $this->settings->getValue('gift_box_coupon_validity_minutes', 30)));
        $minOrder = max(0.0, (float) $this->settings->getValue('gift_box_min_order', 0));

        if ($mode === 'fixed' || $minPercent === $maxPercent) {
            $percent = $mode === 'fixed' ? $fixedPercent : $minPercent;
        } else {
            // If range cleanly aligns to 5% steps (e.g. 10..25), pick weighted step; otherwise weighted integer in range
            $span = $maxPercent - $minPercent;
            if ($span >= 5 && $minPercent % 5 === 0 && $maxPercent % 5 === 0) {
                $candidates = range($minPercent, $maxPercent, 5);
            } else {
                $candidates = range($minPercent, $maxPercent, 1);
            }

            $count = count($candidates);
            $weights = [];
            foreach ($candidates as $idx => $val) {
                // Slightly favor low-to-mid percentages while keeping top prize exciting and reachable
                $distanceFromMid = abs($idx - ($count - 1) * 0.35);
                $weights[$idx] = max(10, (int) round(45 - $distanceFromMid * 10));
            }

            $totalWeight = array_sum($weights);
            $roll = random_int(1, max(1, $totalWeight));
            $percent = $candidates[0];
            foreach ($candidates as $idx => $val) {
                $roll -= $weights[$idx];
                if ($roll <= 0) {
                    $percent = $val;
                    break;
                }
            }
        }

        $code = "GIFT{$percent}";
        $selected = Coupon::query()->updateOrCreate(
            ['code' => $code],
            [
                'type' => CouponType::PERCENT,
                'value' => $percent,
                'min_order' => $minOrder,
                'active' => true,
                'is_gift_coupon' => true,
                'gift_weight' => 25,
                'expires_at' => now()->addYear()->toDateString(),
                'description' => sprintf('هدية صندوق الخصم — خصم %d%%', $percent),
            ]
        );

        $isVip = $mode === 'range' && $percent >= $maxPercent;

        return [
            'coupon' => $selected,
            'expiresAtTimestamp' => now()->addMinutes($validityMinutes)->getTimestampMs(),
            'badge' => $isVip ? "{$percent}% VIP" : "{$percent}%",
            'vip' => $isVip,
            'title' => match (true) {
                $mode === 'fixed' => 'هديتكِ جاهزة!',
                $percent >= $maxPercent => 'الجائزة الكبرى!',
                $percent >= ($minPercent + $maxPercent) / 2 => 'خصم VIP مميز!',
                default => 'هدية رائعة لكِ!',
            },
            'subtitle' => sprintf('خصم %d%% فوري على جميع منتجات وباقات PIOVERA', $percent),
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
