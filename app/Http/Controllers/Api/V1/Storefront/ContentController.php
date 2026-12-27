<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\DTOs\Content\ReviewDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Content\StoreReviewRequest;
use App\Http\Resources\Api\V1\FaqResource;
use App\Http\Resources\Api\V1\ReviewResource;
use App\Services\Content\FaqService;
use App\Services\Content\ReviewService;
use App\Services\Settings\StoreSettingsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StoreSettingsService $settingsService,
        private readonly ReviewService $reviewService,
        private readonly FaqService $faqService,
    ) {
    }

    public function settings(): JsonResponse
    {
        return $this->successResponse(
            $this->settingsService->getSettings(onlyActiveZones: true),
            'تم جلب إعدادات المتجر بنجاح'
        );
    }

    public function reviews(Request $request): JsonResponse
    {
        $productId = $request->query('product_id');
        $reviews = $this->reviewService->list(
            onlyApproved: true,
            productId: is_numeric($productId) ? (int) $productId : null
        );

        return $this->paginatedOrCollectionResponse($reviews, ReviewResource::class, 'تم جلب تقييمات العميلات بنجاح');
    }

    public function submitReview(StoreReviewRequest $request): JsonResponse
    {
        $review = $this->reviewService->create(
            ReviewDTO::fromArray($request->validated()),
            autoApprove: false
        );

        return $this->resourceResponse(
            new ReviewResource($review),
            'شكراً لمشاركتكِ! سيتم نشر تقييمكِ بعد المراجعة',
            201
        );
    }

    public function faqs(): JsonResponse
    {
        $faqs = $this->faqService->list(onlyActive: true);

        return $this->paginatedOrCollectionResponse($faqs, FaqResource::class, 'تم جلب الأسئلة الشائعة بنجاح');
    }
}
