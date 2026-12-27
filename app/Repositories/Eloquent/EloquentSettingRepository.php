<?php

namespace App\Repositories\Eloquent;

use App\Models\StoreSetting;
use App\Repositories\Contracts\SettingRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepository<StoreSetting>
 */
class EloquentSettingRepository extends BaseRepository implements SettingRepositoryInterface
{
    public function __construct(StoreSetting $model)
    {
        parent::__construct($model);
    }

    public function getByGroup(string $group): Collection
    {
        return $this->model->newQuery()->where('group', $group)->get();
    }

    public function getValue(string $key, mixed $default = null): mixed
    {
        $setting = $this->model->newQuery()->where('key', $key)->first();

        return $setting ? $setting->typedValue() : $default;
    }

    public function setValue(string $group, string $key, mixed $value, string $type = 'string'): StoreSetting
    {
        $stored = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;

        return $this->model->newQuery()->updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => $stored,
                'type' => $type,
            ]
        );
    }
}
