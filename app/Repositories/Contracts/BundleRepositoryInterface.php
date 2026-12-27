<?php

namespace App\Repositories\Contracts;

use App\Models\Bundle;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Bundle>
 */
interface BundleRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @return Collection<int, Bundle>
     */
    public function allOrdered(bool $onlyActive = false): Collection;

    public function findByIdentifier(int|string $identifier): ?Bundle;

    /**
     * @param array<int, array{quantity: int}> $productQuantities
     */
    public function syncProducts(Bundle $bundle, array $productQuantities): Bundle;
}
