<?php

namespace App\Repositories\Eloquent;

use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Product>
 */
class EloquentProductRepository extends BaseRepository implements ProductRepositoryInterface
{
    public function __construct(Product $model)
    {
        parent::__construct($model);
    }

    public function filter(array $filters, bool $onlyApproved = false): Collection|LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with('category');

        if ($onlyApproved) {
            $query->approved();
        } elseif (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['category'])) {
            $categoryIdentifier = $filters['category'];
            $query->whereHas('category', function (Builder $builder) use ($categoryIdentifier): void {
                if (is_int($categoryIdentifier) || ctype_digit((string) $categoryIdentifier)) {
                    $builder->where('id', (int) $categoryIdentifier);
                } else {
                    $builder->where('code', $categoryIdentifier)->orWhere('slug', $categoryIdentifier);
                }
            });
        }

        if (isset($filters['featured']) && $filters['featured'] !== null) {
            $query->where('featured', filter_var($filters['featured'], FILTER_VALIDATE_BOOLEAN));
        }

        if (! empty($filters['in_stock'])) {
            $query->where('stock', '>', 0);
        }

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $likeOp = $this->model->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function (Builder $builder) use ($term, $likeOp): void {
                $builder->where('name', $likeOp, $term)
                    ->orWhere('english_name', $likeOp, $term)
                    ->orWhere('short_description', $likeOp, $term)
                    ->orWhere('code', $likeOp, $term);
            });
        }

        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowedSorts = ['created_at', 'price', 'stock', 'rating', 'name', 'id'];

        if (in_array($sortBy, $allowedSorts, true)) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            $query->latest('id');
        }

        if (! empty($filters['per_page'])) {
            return $query->paginate(min(100, max(1, (int) $filters['per_page'])));
        }

        return $query->get();
    }

    public function findByIdentifier(int|string $identifier): ?Product
    {
        return $this->applyIdentifierQuery($this->model->newQuery()->with('category'), $identifier)->first();
    }

    public function findByIdentifierForUpdate(int|string $identifier): ?Product
    {
        return $this->applyIdentifierQuery($this->model->newQuery()->lockForUpdate(), $identifier)->first();
    }

    public function findManyForUpdate(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection();
        }

        return $this->model->newQuery()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function getLowStock(int $threshold = 10): Collection
    {
        return $this->model->newQuery()
            ->with('category')
            ->lowStock($threshold)
            ->orderBy('stock')
            ->get();
    }

    private function applyIdentifierQuery(Builder $query, int|string $identifier): Builder
    {
        if (is_int($identifier) || ctype_digit((string) $identifier)) {
            return $query->where('id', (int) $identifier);
        }

        return $query->where('code', $identifier)->orWhere('slug', $identifier);
    }
}
