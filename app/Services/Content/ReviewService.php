<?php

namespace App\Services\Content;

use App\Domain\Enums\ActivityEntity;
use App\Domain\Enums\OrderStatus;
use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Exceptions\UnauthorizedActionException;
use App\DTOs\Audit\ActivityLogDTO;
use App\DTOs\Content\ReviewDTO;
use App\Models\Order;
use App\Models\Review;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use App\Services\Audit\ActivityLogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ReviewService
{
    public function __construct(
        private readonly ReviewRepositoryInterface $reviews,
        private readonly OrderRepositoryInterface $orders,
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

    /**
     * Automatically publish a verified customer review right when a paid order is placed.
     */
    public function createFromOrder(Order $order, string $comment, int $rating = 5): Review
    {
        $cleanComment = trim($comment);
        $safeRating = min(5, max(1, $rating));

        $firstItem = $order->relationLoaded('items') ? $order->items->first() : $order->items()->first();
        $productLabel = $firstItem?->name ?: 'مجموعة GO SMOOTH';
        $cityDisplay = $this->formatCustomerLocation($order->governorate, $order->city);

        $attributes = [
            'product_id' => $firstItem?->product_id,
            'customer_name' => $order->customer_name,
            'city' => $cityDisplay,
            'rating' => $safeRating,
            'product_label' => $productLabel,
            'comment' => $cleanComment,
            'is_verified' => true,
            'is_approved' => true,
            'display_date' => 'الآن',
        ];

        if ($this->hasOrderColumns()) {
            $attributes['order_id'] = $order->id;
            $attributes['order_code'] = $order->order_code;
            $attributes['customer_phone'] = $this->normalizePhone($order->customer_phone);
            $attributes['edit_token'] = Str::random(48);
        }

        $review = $this->reviews->create($attributes);

        $this->activityLog->record(new ActivityLogDTO(
            entity: ActivityEntity::REVIEW,
            action: 'تقييم من طلب مدفوع',
            summary: sprintf('نشرت "%s" تعليقاً للطلب %s', $order->customer_name, $order->order_code),
            entityId: (string) $review->id,
            actor: $order->customer_name,
        ));

        return $review;
    }

    /**
     * Create or update the customer's public review for a paid order.
     */
    public function upsertForOrder(
        int|string $orderIdentifier,
        string $comment,
        int $rating = 5,
        ?string $editToken = null,
        ?string $phoneVerification = null,
    ): Review {
        return DB::transaction(function () use ($orderIdentifier, $comment, $rating, $editToken, $phoneVerification): Review {
            $order = $this->orders->findByIdentifier($orderIdentifier);
            if (! $order) {
                throw new ResourceNotFoundException('الطلب المطلوب غير موجود');
            }

            if ($order->status === OrderStatus::REJECTED) {
                throw new BusinessRuleException('لا يمكن إضافة أو تعديل تقييم لطلب مرفوض', 'ORDER_REJECTED');
            }

            $existing = $this->findExistingForOrder($order);
            $this->assertCustomerOwnsOrderOrReview($order, $existing, $editToken, $phoneVerification);

            $cleanComment = trim($comment);
            $safeRating = min(5, max(1, $rating));

            if ($existing) {
                $updates = [
                    'comment' => $cleanComment,
                    'rating' => $safeRating,
                    'is_approved' => true,
                ];

                if ($this->hasOrderColumns() && empty($existing->edit_token)) {
                    $updates['edit_token'] = Str::random(48);
                }

                $updated = $this->reviews->update($existing, $updates);

                $this->activityLog->record(new ActivityLogDTO(
                    entity: ActivityEntity::REVIEW,
                    action: 'تعديل تعليق العميلة',
                    summary: sprintf('عدّلت "%s" تعليقها على الطلب %s', $order->customer_name, $order->order_code),
                    entityId: (string) $updated->id,
                    actor: $order->customer_name,
                ));

                return $updated;
            }

            return $this->createFromOrder($order, $cleanComment, $safeRating);
        });
    }

    /**
     * Allow the customer to edit their existing review at any time using their edit token or order+phone verification.
     */
    public function updateByCustomer(
        int $reviewId,
        string $comment,
        int $rating,
        ?string $editToken = null,
        ?string $orderCode = null,
        ?string $phoneVerification = null,
    ): Review {
        return DB::transaction(function () use ($reviewId, $comment, $rating, $editToken, $orderCode, $phoneVerification): Review {
            $review = $this->reviews->findById($reviewId);
            if (! $review) {
                throw new ResourceNotFoundException('التعليق المطلوب غير موجود أو تم حذفه');
            }

            $order = null;
            if ($this->hasOrderColumns() && $review->order_id) {
                $order = $this->orders->findByIdentifier($review->order_id);
            } elseif ($orderCode !== null && trim($orderCode) !== '') {
                $order = $this->orders->findByIdentifier($orderCode);
            }

            $this->assertCustomerOwnsReview($review, $order, $editToken, $orderCode, $phoneVerification);

            $updated = $this->reviews->update($review, [
                'comment' => trim($comment),
                'rating' => min(5, max(1, $rating)),
            ]);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::REVIEW,
                action: 'تعديل تعليق العميلة',
                summary: sprintf('عدّلت "%s" تعليقها في آراء العميلات', $updated->customer_name),
                entityId: (string) $updated->id,
                actor: $updated->customer_name,
            ));

            return $updated;
        });
    }

    /**
     * Verify a customer by order code + phone from any device so they can add or edit their review.
     *
     * @return array{order: Order, review: ?Review}
     */
    public function lookupByOrderAndPhone(string $orderCode, string $phone): array
    {
        $order = $this->orders->findByIdentifier($orderCode);
        if (! $order) {
            throw new ResourceNotFoundException('لم يتم العثور على طلب بهذا الكود');
        }

        if (! $this->phoneMatchesOrder($order, $phone)) {
            throw new UnauthorizedActionException('رقم الموبايل لا يطابق بيانات هذا الطلب');
        }

        if ($order->status === OrderStatus::REJECTED) {
            throw new BusinessRuleException('هذا الطلب مرفوض ولا يمكن إضافة تقييم له', 'ORDER_REJECTED');
        }

        $review = $this->findExistingForOrder($order);

        if ($review && $this->hasOrderColumns() && empty($review->edit_token)) {
            $review = $this->reviews->update($review, [
                'edit_token' => Str::random(48),
            ]);
        }

        return [
            'order' => $order,
            'review' => $review,
        ];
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

    private function findExistingForOrder(Order $order): ?Review
    {
        if (! $this->hasOrderColumns()) {
            return null;
        }

        return Review::query()
            ->where('order_id', $order->id)
            ->orWhere('order_code', $order->order_code)
            ->latest('id')
            ->first();
    }

    private function assertCustomerOwnsOrderOrReview(
        Order $order,
        ?Review $review,
        ?string $editToken,
        ?string $phoneVerification,
    ): void {
        if ($review && $this->tokenMatchesReview($review, $editToken)) {
            return;
        }

        if ($phoneVerification !== null && trim($phoneVerification) !== '' && $this->phoneMatchesOrder($order, $phoneVerification)) {
            return;
        }

        throw new UnauthorizedActionException('يرجى التحقق برقم الموبايل المسجّل في الطلب لإضافة أو تعديل التعليق');
    }

    private function assertCustomerOwnsReview(
        Review $review,
        ?Order $order,
        ?string $editToken,
        ?string $orderCode,
        ?string $phoneVerification,
    ): void {
        if ($this->tokenMatchesReview($review, $editToken)) {
            return;
        }

        if ($phoneVerification !== null && trim($phoneVerification) !== '') {
            $cleanInput = $this->normalizePhone($phoneVerification);

            if ($order && $this->phoneMatchesOrder($order, $cleanInput)) {
                $reviewOrderCode = strtoupper(trim((string) ($review->order_code ?? '')));
                $orderCodeUpper = strtoupper(trim((string) $order->order_code));
                if ($review->order_id === $order->id || ($reviewOrderCode !== '' && $reviewOrderCode === $orderCodeUpper)) {
                    return;
                }
            }

            $storedPhone = $this->normalizePhone((string) ($review->customer_phone ?? ''));
            $reviewOrderCode = strtoupper(trim((string) ($review->order_code ?? '')));
            $providedOrderCode = strtoupper(trim((string) ($orderCode ?? '')));
            if (
                $storedPhone !== '' &&
                $cleanInput === $storedPhone &&
                ($reviewOrderCode === '' || $providedOrderCode === '' || $reviewOrderCode === $providedOrderCode)
            ) {
                return;
            }
        }

        throw new UnauthorizedActionException('غير مصرح بتعديل هذا التعليق');
    }

    private function tokenMatchesReview(Review $review, ?string $editToken): bool
    {
        if (! $this->hasOrderColumns()) {
            return false;
        }

        $stored = trim((string) ($review->edit_token ?? ''));
        $provided = trim((string) ($editToken ?? ''));

        return $stored !== '' && $provided !== '' && hash_equals($stored, $provided);
    }

    private function phoneMatchesOrder(Order $order, string $rawPhone): bool
    {
        $cleanInput = $this->normalizePhone($rawPhone);
        if ($cleanInput === '') {
            return false;
        }

        $primary = $this->normalizePhone((string) $order->customer_phone);
        $backup = $this->normalizePhone((string) ($order->customer_backup_phone ?? ''));

        return $cleanInput === $primary || ($backup !== '' && $cleanInput === $backup);
    }

    private function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '20') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }

        return strlen($digits) >= 10 ? $digits : '';
    }

    private function formatCustomerLocation(?string $governorate, ?string $city): string
    {
        $gov = trim((string) ($governorate ?? ''));
        $area = trim((string) ($city ?? ''));

        if ($gov !== '' && $area !== '' && mb_strtolower($gov) !== mb_strtolower($area)) {
            return sprintf('%s — %s', $gov, $area);
        }

        return $gov !== '' ? $gov : $area;
    }

    private function hasOrderColumns(): bool
    {
        static $cached = null;
        if ($cached === null || app()->runningUnitTests()) {
            try {
                $cached = Schema::hasColumn('reviews', 'order_id') && Schema::hasColumn('reviews', 'edit_token');
            } catch (\Throwable) {
                $cached = false;
            }
        }

        return $cached;
    }
}
