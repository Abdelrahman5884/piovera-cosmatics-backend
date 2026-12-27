<?php

namespace App\Repositories\Contracts;

use App\Models\Review;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Review>
 */
interface ReviewRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @return Collection<int, Review>
     */
    public function list(bool $onlyApproved = true, ?int $productId = null): Collection;
}
