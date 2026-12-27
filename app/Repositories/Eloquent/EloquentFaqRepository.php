<?php

namespace App\Repositories\Eloquent;

use App\Models\Faq;
use App\Repositories\Contracts\FaqRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<Faq>
 */
class EloquentFaqRepository extends BaseRepository implements FaqRepositoryInterface
{
    public function __construct(Faq $model)
    {
        parent::__construct($model);
    }

    public function allOrdered(bool $onlyActive = true): Collection
    {
        $query = $this->model->newQuery()->ordered();

        if ($onlyActive) {
            $query->active();
        }

        return $query->get();
    }

    public function getNextSortOrder(): int
    {
        return (int) $this->model->newQuery()->max('sort_order') + 1;
    }
}
