<?php

namespace App\Repositories\Contracts;

use App\Models\ActivityLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<ActivityLog>
 */
interface ActivityLogRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param array<string, mixed> $filters
     * @return Collection<int, ActivityLog>|LengthAwarePaginator<int, ActivityLog>
     */
    public function filter(array $filters): Collection|LengthAwarePaginator;
}
