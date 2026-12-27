<?php

namespace App\Repositories\Contracts;

use App\Models\StoreSetting;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<StoreSetting>
 */
interface SettingRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @return Collection<int, StoreSetting>
     */
    public function getByGroup(string $group): Collection;

    public function getValue(string $key, mixed $default = null): mixed;

    public function setValue(string $group, string $key, mixed $value, string $type = 'string'): StoreSetting;
}
