<?php

namespace App\Repositories\Contracts;

use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<ShippingZone>
 */
interface ShippingZoneRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @return Collection<int, ShippingZone>
     */
    public function allOrdered(bool $onlyActive = false): Collection;

    public function findByIdentifierOrName(int|string $identifier): ?ShippingZone;
}
