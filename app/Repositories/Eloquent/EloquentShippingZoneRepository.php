<?php

namespace App\Repositories\Eloquent;

use App\Models\ShippingZone;
use App\Repositories\Contracts\ShippingZoneRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<ShippingZone>
 */
class EloquentShippingZoneRepository extends BaseRepository implements ShippingZoneRepositoryInterface
{
    public function __construct(ShippingZone $model)
    {
        parent::__construct($model);
    }

    public function allOrdered(bool $onlyActive = false): Collection
    {
        $query = $this->model->newQuery()->ordered();

        if ($onlyActive) {
            $query->active();
        }

        return $query->get();
    }

    public function findByIdentifierOrName(int|string $identifier): ?ShippingZone
    {
        if (is_int($identifier) || ctype_digit((string) $identifier)) {
            return $this->model->newQuery()->find((int) $identifier);
        }

        $clean = trim($identifier);

        return $this->model->newQuery()
            ->where('code', $clean)
            ->orWhere('name', $clean)
            ->first();
    }
}
