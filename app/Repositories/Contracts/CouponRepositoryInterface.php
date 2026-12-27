<?php

namespace App\Repositories\Contracts;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Coupon>
 */
interface CouponRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @return Collection<int, Coupon>
     */
    public function allLatest(): Collection;

    public function findByCode(string $code): ?Coupon;

    public function findByIdentifier(int|string $identifier): ?Coupon;

    /**
     * @return Collection<int, Coupon>
     */
    public function getActiveGiftCoupons(): Collection;

    public function incrementUsage(Coupon $coupon): void;
}
