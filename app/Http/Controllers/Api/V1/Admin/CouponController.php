<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\DTOs\Marketing\CouponDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Marketing\StoreCouponRequest;
use App\Http\Requests\Api\V1\Marketing\UpdateCouponRequest;
use App\Http\Resources\Api\V1\CouponResource;
use App\Services\Marketing\CouponService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class CouponController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CouponService $couponService,
    ) {
    }

    public function index(): JsonResponse
    {
        $coupons = $this->couponService->list();

        return $this->paginatedOrCollectionResponse($coupons, CouponResource::class, 'تم جلب أكواد الخصم بنجاح');
    }

    public function store(StoreCouponRequest $request): JsonResponse
    {
        $coupon = $this->couponService->create(CouponDTO::fromArray($request->validated()));

        return $this->resourceResponse(new CouponResource($coupon), 'تم إنشاء كود الخصم بنجاح', 201);
    }

    public function update(UpdateCouponRequest $request, string $identifier): JsonResponse
    {
        $coupon = $this->couponService->update($identifier, CouponDTO::fromArray($request->validated()));

        return $this->resourceResponse(new CouponResource($coupon), 'تم تحديث كود الخصم بنجاح');
    }

    public function destroy(string $identifier): JsonResponse
    {
        $this->couponService->delete($identifier);

        return $this->successResponse(null, 'تم حذف كود الخصم بنجاح');
    }
}
