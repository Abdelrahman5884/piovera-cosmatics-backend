<?php

namespace App\Repositories\Eloquent;

use App\Models\Coupon;
use App\Repositories\Contracts\CouponRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Coupon>
 */
class EloquentCouponRepository extends BaseRepository implements CouponRepositoryInterface
{
    public function __construct(Coupon $model)
    {
        parent::__construct($model);
    }

    public function allLatest(): Collection
    {
        return $this->model->newQuery()->latest('id')->get();
    }

    public function findByCode(string $code): ?Coupon
    {
        return $this->model->newQuery()
            ->whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])
            ->first();
    }

    public function findByIdentifier(int|string $identifier): ?Coupon
    {
        if (is_int($identifier) || ctype_digit((string) $identifier)) {
            return $this->model->newQuery()->find((int) $identifier);
        }

        return $this->findByCode((string) $identifier);
    }

    public function getActiveGiftCoupons(): Collection
    {
        return $this->model->newQuery()
            ->activeGiftCoupons()
            ->orderBy('value')
            ->get();
    }

    public function incrementUsage(Coupon $coupon): void
    {
        $this->model->newQuery()
            ->whereKey($coupon->getKey())
            ->increment('usage_count');
    }
}
