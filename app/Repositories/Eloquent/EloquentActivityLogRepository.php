<?php

namespace App\Repositories\Eloquent;

use App\Models\ActivityLog;
use App\Repositories\Contracts\ActivityLogRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<ActivityLog>
 */
class EloquentActivityLogRepository extends BaseRepository implements ActivityLogRepositoryInterface
{
    public function __construct(ActivityLog $model)
    {
        parent::__construct($model);
    }

    public function filter(array $filters): Collection|LengthAwarePaginator
    {
        $query = $this->model->newQuery()->latest('created_at')->latest('id');

        if (! empty($filters['entity']) && $filters['entity'] !== 'all') {
            $query->where('entity', $filters['entity']);
        }

        if (! empty($filters['search'])) {
            $like = '%'.trim((string) $filters['search']).'%';
            $query->where(function (Builder $builder) use ($like): void {
                $builder->where('action', 'like', $like)
                    ->orWhere('summary', 'like', $like)
                    ->orWhere('actor', 'like', $like)
                    ->orWhere('entity_id', 'like', $like);
            });
        }

        if (! empty($filters['per_page'])) {
            return $query->paginate(min(200, max(1, (int) $filters['per_page'])));
        }

        $limit = min(500, max(1, (int) ($filters['limit'] ?? 200)));

        return $query->limit($limit)->get();
    }
}
