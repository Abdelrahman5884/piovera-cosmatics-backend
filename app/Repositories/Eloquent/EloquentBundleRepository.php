<?php

namespace App\Repositories\Eloquent;

use App\Models\Bundle;
use App\Repositories\Contracts\BundleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Bundle>
 */
class EloquentBundleRepository extends BaseRepository implements BundleRepositoryInterface
{
    public function __construct(Bundle $model)
    {
        parent::__construct($model);
    }

    public function allOrdered(bool $onlyActive = false): Collection
    {
        $query = $this->model->newQuery()->with('products')->ordered();

        if ($onlyActive) {
            $query->active();
        }

        return $query->get();
    }

    public function findByIdentifier(int|string $identifier): ?Bundle
    {
        $query = $this->model->newQuery()->with('products');

        if (is_int($identifier) || ctype_digit((string) $identifier)) {
            return $query->find((int) $identifier);
        }

        return $query->where('code', $identifier)
            ->orWhere('slug', $identifier)
            ->first();
    }

    public function syncProducts(Bundle $bundle, array $productQuantities): Bundle
    {
        $bundle->products()->sync($productQuantities);

        return $bundle->load('products');
    }
}
