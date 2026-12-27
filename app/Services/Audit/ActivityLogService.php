<?php

namespace App\Services\Audit;

use App\DTOs\Audit\ActivityLogDTO;
use App\Models\ActivityLog;
use App\Repositories\Contracts\ActivityLogRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class ActivityLogService
{
    public function __construct(
        private readonly ActivityLogRepositoryInterface $activityLogs,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return Collection<int, ActivityLog>|LengthAwarePaginator<int, ActivityLog>
     */
    public function list(array $filters = []): Collection|LengthAwarePaginator
    {
        return $this->activityLogs->filter($filters);
    }

    public function record(ActivityLogDTO $dto): ActivityLog
    {
        $user = Auth::user();
        $actor = $dto->actor ?? ($user?->name ?: 'Super Admin');
        $userId = $dto->userId ?? ($user?->getAuthIdentifier());
        $ipAddress = $dto->ipAddress ?? request()?->ip();

        return $this->activityLogs->create([
            'user_id' => $userId,
            'actor' => $actor,
            'entity' => $dto->entity,
            'entity_id' => $dto->entityId,
            'action' => $dto->action,
            'summary' => $dto->summary,
            'old_value' => $dto->oldValue,
            'new_value' => $dto->newValue,
            'metadata' => $dto->metadata,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
