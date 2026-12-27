<?php

namespace App\Services\Content;

use App\Domain\Enums\ActivityEntity;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\DTOs\Audit\ActivityLogDTO;
use App\DTOs\Content\ReviewDTO;
use App\Models\Review;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use App\Services\Audit\ActivityLogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ReviewService
{
    public function __construct(
        private readonly ReviewRepositoryInterface $reviews,
        private readonly ActivityLogService $activityLog,
    ) {
    }

    /**
     * @return Collection<int, Review>
     */
    public function list(bool $onlyApproved = true, ?int $productId = null): Collection
    {
        return $this->reviews->list($onlyApproved, $productId);
    }

    public function create(ReviewDTO $dto, bool $autoApprove = false): Review
    {
        return DB::transaction(function () use ($dto, $autoApprove): Review {
            $review = $this->reviews->create([
                'product_id' => $dto->productId,
                'customer_name' => (string) $dto->customerName,
                'city' => $dto->city ?? '',
                'rating' => $dto->rating ?? 5,
                'product_label' => $dto->productLabel ?? '',
                'comment' => (string) $dto->comment,
                'is_verified' => $dto->isVerified ?? $autoApprove,
                'is_approved' => $dto->isApproved ?? $autoApprove,
                'display_date' => $dto->displayDate ?: 'الآن',
            ]);

            if ($autoApprove) {
                $this->activityLog->record(new ActivityLogDTO(
                    entity: ActivityEntity::REVIEW,
                    action: 'إضافة تقييم',
                    summary: sprintf('تمت إضافة تقييم من "%s"', $review->customer_name),
                    entityId: (string) $review->id,
                ));
            }

            return $review;
        });
    }

    public function update(int $id, ReviewDTO $dto): Review
    {
        return DB::transaction(function () use ($id, $dto): Review {
            $review = $this->reviews->findById($id);
            if (! $review) {
                throw new ResourceNotFoundException('التقييم المطلوب غير موجود');
            }

            $attributes = [];
            if ($dto->customerName !== null) {
                $attributes['customer_name'] = $dto->customerName;
            }
            if ($dto->city !== null) {
                $attributes['city'] = $dto->city;
            }
            if ($dto->rating !== null) {
                $attributes['rating'] = $dto->rating;
            }
            if ($dto->productLabel !== null) {
                $attributes['product_label'] = $dto->productLabel;
            }
            if ($dto->comment !== null) {
                $attributes['comment'] = $dto->comment;
            }
            if ($dto->isVerified !== null) {
                $attributes['is_verified'] = $dto->isVerified;
            }
            if ($dto->isApproved !== null) {
                $attributes['is_approved'] = $dto->isApproved;
            }
            if ($dto->displayDate !== null) {
                $attributes['display_date'] = $dto->displayDate;
            }

            $updated = $this->reviews->update($review, $attributes);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::REVIEW,
                action: 'تحديث تقييم',
                summary: sprintf('تم تعديل تقييم "%s"', $updated->customer_name),
                entityId: (string) $updated->id,
            ));

            return $updated;
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $review = $this->reviews->findById($id);
            if (! $review) {
                throw new ResourceNotFoundException('التقييم المطلوب غير موجود');
            }

            $name = $review->customer_name;
            $this->reviews->delete($review);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::REVIEW,
                action: 'حذف تقييم',
                summary: sprintf('تم حذف تقييم "%s"', $name),
                entityId: (string) $id,
            ));
        });
    }
}
