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

    public function upsertOrderReview(Request $request, string $identifier): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:2', 'max:2000'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'edit_token' => ['nullable', 'string', 'max:120'],
            'editToken' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
        ], [
            'text.required' => 'يرجى كتابة تعليقكِ أولاً',
            'text.min' => 'يرجى كتابة تعليق من حرفين على الأقل',
        ]);

        $review = $this->reviewService->upsertForOrder(
            orderIdentifier: $identifier,
            comment: (string) $validated['text'],
            rating: (int) ($validated['rating'] ?? 5),
            editToken: $validated['edit_token'] ?? $validated['editToken'] ?? null,
            phoneVerification: $validated['phone'] ?? null,
        );

        return $this->resourceResponse(
            new ReviewResource($review, includeEditToken: true),
            'تم نشر تعليقكِ في آراء العميلات بنجاح',
            200
        );
    }

    public function updateCustomerReview(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:2', 'max:2000'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'edit_token' => ['nullable', 'string', 'max:120'],
            'editToken' => ['nullable', 'string', 'max:120'],
            'order_code' => ['nullable', 'string', 'max:32'],
            'orderCode' => ['nullable', 'string', 'max:32'],
            'phone' => ['nullable', 'string', 'max:32'],
        ], [
            'text.required' => 'يرجى كتابة تعليقكِ أولاً',
            'text.min' => 'يرجى كتابة تعليق من حرفين على الأقل',
        ]);

        $review = $this->reviewService->updateByCustomer(
            reviewId: $id,
            comment: (string) $validated['text'],
            rating: (int) $validated['rating'],
            editToken: $validated['edit_token'] ?? $validated['editToken'] ?? null,
            orderCode: $validated['order_code'] ?? $validated['orderCode'] ?? null,
            phoneVerification: $validated['phone'] ?? null,
        );

        return $this->resourceResponse(
            new ReviewResource($review, includeEditToken: true),
            'تم تحديث تعليقكِ بنجاح'
        );
    }

    public function lookupCustomerReview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_code' => ['required_without:orderCode', 'nullable', 'string', 'max:32'],
            'orderCode' => ['required_without:order_code', 'nullable', 'string', 'max:32'],
            'phone' => ['required', 'string', 'min:10', 'max:32'],
        ], [
            'order_code.required_without' => 'يرجى إدخال كود الطلب',
            'orderCode.required_without' => 'يرجى إدخال كود الطلب',
            'phone.required' => 'يرجى إدخال رقم الموبايل المسجّل في الطلب',
        ]);

        $orderCode = (string) ($validated['order_code'] ?? $validated['orderCode']);
        $result = $this->reviewService->lookupByOrderAndPhone($orderCode, (string) $validated['phone']);

        return $this->successResponse([
            'order' => [
                'id' => $result['order']->id,
                'orderCode' => $result['order']->order_code,
                'customerName' => $result['order']->customer_name,
                'city' => $result['order']->city,
                'governorate' => $result['order']->governorate,
            ],
            'review' => $result['review']
                ? (new ReviewResource($result['review'], includeEditToken: true))->resolve($request)
                : null,
        ], 'تم التحقق من بيانات الطلب بنجاح');
    }

    public function faqs(): JsonResponse
    {
        $faqs = $this->faqService->list(onlyActive: true);

        return $this->paginatedOrCollectionResponse($faqs, FaqResource::class, 'تم جلب الأسئلة الشائعة بنجاح');
    }
}
