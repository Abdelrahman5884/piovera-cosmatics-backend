<?php

namespace App\Repositories\Contracts;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Faq>
 */
interface FaqRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @return Collection<int, Faq>
     */
    public function allOrdered(bool $onlyActive = true): Collection;

    public function getNextSortOrder(): int;
}
