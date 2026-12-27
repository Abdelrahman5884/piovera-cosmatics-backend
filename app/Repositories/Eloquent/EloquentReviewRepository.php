<?php

namespace App\Repositories\Eloquent;

use App\Models\Review;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Review>
 */
class EloquentReviewRepository extends BaseRepository implements ReviewRepositoryInterface
{
    public function __construct(Review $model)
    {
        parent::__construct($model);
    }

    public function list(bool $onlyApproved = true, ?int $productId = null): Collection
    {
        $query = $this->model->newQuery()->with('product')->latest('id');

        if ($onlyApproved) {
            $query->approved();
        }

        if ($productId !== null) {
            $query->where('product_id', $productId);
        }

        return $query->get();
    }
}
