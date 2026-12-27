<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ActivityLog
 */
class ActivityLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'timestamp' => $this->created_at?->toISOString(),
            'actor' => $this->actor,
            'entity' => $this->entity?->value ?? (string) $this->entity,
            'entityId' => $this->entity_id,
            'action' => $this->action,
            'summary' => $this->summary,
            'oldValue' => $this->old_value ?? '',
            'newValue' => $this->new_value ?? '',
        ];
    }
}
