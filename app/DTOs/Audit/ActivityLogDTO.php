<?php

namespace App\DTOs\Audit;

use App\Domain\Enums\ActivityEntity;

readonly class ActivityLogDTO
{
    /**
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        public ActivityEntity $entity,
        public string $action,
        public string $summary,
        public ?string $entityId = null,
        public ?string $oldValue = null,
        public ?string $newValue = null,
        public ?string $actor = null,
        public ?int $userId = null,
        public ?array $metadata = null,
        public ?string $ipAddress = null,
    ) {
    }
}
