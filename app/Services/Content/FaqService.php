<?php

namespace App\Services\Content;

use App\Domain\Enums\ActivityEntity;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\DTOs\Audit\ActivityLogDTO;
use App\DTOs\Content\FaqDTO;
use App\Models\Faq;
use App\Repositories\Contracts\FaqRepositoryInterface;
use App\Services\Audit\ActivityLogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class FaqService
{
    public function __construct(
        private readonly FaqRepositoryInterface $faqs,
        private readonly ActivityLogService $activityLog,
    ) {
    }

    /**
     * @return Collection<int, Faq>
     */
    public function list(bool $onlyActive = true): Collection
    {
        return $this->faqs->allOrdered($onlyActive);
    }

    public function create(FaqDTO $dto): Faq
    {
        return DB::transaction(function () use ($dto): Faq {
            $faq = $this->faqs->create([
                'question' => (string) $dto->question,
                'answer' => (string) $dto->answer,
                'sort_order' => $dto->sortOrder ?? $this->faqs->getNextSortOrder(),
                'is_active' => $dto->isActive ?? true,
            ]);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::FAQ,
                action: 'إضافة سؤال شائع',
                summary: sprintf('تمت إضافة سؤال: %s', $faq->question),
                entityId: (string) $faq->id,
            ));

            return $faq;
        });
    }

    public function update(int $id, FaqDTO $dto): Faq
    {
        return DB::transaction(function () use ($id, $dto): Faq {
            $faq = $this->faqs->findById($id);
            if (! $faq) {
                throw new ResourceNotFoundException('السؤال المطلوب غير موجود');
            }

            $attributes = [];
            if ($dto->question !== null) {
                $attributes['question'] = $dto->question;
            }
            if ($dto->answer !== null) {
                $attributes['answer'] = $dto->answer;
            }
            if ($dto->sortOrder !== null) {
                $attributes['sort_order'] = $dto->sortOrder;
            }
            if ($dto->isActive !== null) {
                $attributes['is_active'] = $dto->isActive;
            }

            $updated = $this->faqs->update($faq, $attributes);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::FAQ,
                action: 'تحديث سؤال شائع',
                summary: sprintf('تم تحديث السؤال رقم %d', $updated->id),
                entityId: (string) $updated->id,
            ));

            return $updated;
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $faq = $this->faqs->findById($id);
            if (! $faq) {
                throw new ResourceNotFoundException('السؤال المطلوب غير موجود');
            }

            $this->faqs->delete($faq);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::FAQ,
                action: 'حذف سؤال شائع',
                summary: sprintf('تم حذف السؤال رقم %d', $id),
                entityId: (string) $id,
            ));
        });
    }
}
