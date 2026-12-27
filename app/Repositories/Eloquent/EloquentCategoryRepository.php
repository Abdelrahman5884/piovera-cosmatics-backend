<?php

namespace App\Repositories\Eloquent;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Category>
 */
class EloquentCategoryRepository extends BaseRepository implements CategoryRepositoryInterface
{
    public function __construct(Category $model)
    {
        parent::__construct($model);
    }

    public function allOrdered(bool $onlyVisible = false, bool $withCounts = false): Collection
    {
        $query = $this->model->newQuery()->ordered();

        if ($onlyVisible) {
            $query->visible();
        }

        if ($withCounts) {
            $query->withCount('products');
        }

        return $query->get();
    }

    public function findByIdentifier(int|string $identifier): ?Category
    {
        $query = $this->model->newQuery()->withCount('products');

        if (is_int($identifier) || ctype_digit((string) $identifier)) {
            return $query->find((int) $identifier);
        }

        return $query->where('code', $identifier)
            ->orWhere('slug', $identifier)
            ->first();
    }

    public function getNextSortOrder(): int
    {
        $max = (int) $this->model->newQuery()->max('sort_order');

        return $max + 1;
    }

    public function reorder(array $orderedIdentifiers): Collection
    {
        foreach (array_values($orderedIdentifiers) as $index => $identifier) {
            $category = $this->findByIdentifier($identifier);
            if ($category) {
                $category->forceFill(['sort_order' => $index + 1])->save();
            }
        }

        return $this->allOrdered(false, true);
    }
}
