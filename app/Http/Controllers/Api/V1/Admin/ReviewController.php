<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\DTOs\Content\ReviewDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Content\StoreReviewRequest;
use App\Http\Requests\Api\V1\Content\UpdateReviewRequest;
use App\Http\Resources\Api\V1\ReviewResource;
use App\Services\Content\ReviewService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ReviewController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ReviewService $reviewService,
    ) {
    }

    public function index(): JsonResponse
    {
        $reviews = $this->reviewService->list(onlyApproved: false);

        return $this->paginatedOrCollectionResponse($reviews, ReviewResource::class, 'تم جلب جميع التقييمات بنجاح');
    }

    public function store(StoreReviewRequest $request): JsonResponse
    {
        $review = $this->reviewService->create(
            ReviewDTO::fromArray($request->validated()),
            autoApprove: true
        );

        return $this->resourceResponse(new ReviewResource($review), 'تمت إضافة التقييم بنجاح', 201);
    }

    public function update(UpdateReviewRequest $request, int $id): JsonResponse
    {
        $review = $this->reviewService->update($id, ReviewDTO::fromArray($request->validated()));

        return $this->resourceResponse(new ReviewResource($review), 'تم تحديث التقييم بنجاح');
    }

    public function destroy(int $id): JsonResponse
    {
        $this->reviewService->delete($id);

        return $this->successResponse(null, 'تم حذف التقييم بنجاح');
    }
}
