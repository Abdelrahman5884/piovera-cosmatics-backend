<?php

namespace App\Repositories\Contracts;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Product>
 */
interface ProductRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param array<string, mixed> $filters
     * @return Collection<int, Product>|LengthAwarePaginator<int, Product>
     */
    public function filter(array $filters, bool $onlyApproved = false): Collection|LengthAwarePaginator;

    public function findByIdentifier(int|string $identifier): ?Product;

    public function findByIdentifierForUpdate(int|string $identifier): ?Product;

    /**
     * @param list<int> $ids
     * @return Collection<int, Product>
     */
    public function findManyForUpdate(array $ids): Collection;

    /**
     * @return Collection<int, Product>
     */
    public function getLowStock(int $threshold = 10): Collection;
}
