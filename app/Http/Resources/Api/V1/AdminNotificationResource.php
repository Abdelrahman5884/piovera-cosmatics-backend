<?php

namespace App\Http\Resources\Api\V1;

use App\Models\AdminNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AdminNotification
 */
class AdminNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->code,
            'numericId' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'body' => $this->body,
            'orderCode' => $this->order_code ?? '',
            'meta' => $this->meta ?? [],
            'isRead' => (bool) $this->is_read,
            'readAt' => $this->read_at?->toISOString(),
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}
