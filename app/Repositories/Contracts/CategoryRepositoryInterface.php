<?php

namespace App\Repositories\Contracts;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Category>
 */
interface CategoryRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @return Collection<int, Category>
     */
    public function allOrdered(bool $onlyVisible = false, bool $withCounts = false): Collection;

    public function findByIdentifier(int|string $identifier): ?Category;

    public function getNextSortOrder(): int;

    /**
     * @param list<int|string> $orderedIdentifiers
     * @return Collection<int, Category>
     */
    public function reorder(array $orderedIdentifiers): Collection;
}
