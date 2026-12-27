<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Marketing\ValidateCouponRequest;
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

    public function validateCode(ValidateCouponRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $result = $this->couponService->evaluate(
            rawCode: (string) $validated['code'],
            subtotal: (float) $validated['subtotal'],
        );

        return $this->successResponse([
            'valid' => $result['valid'],
            'message' => $result['message'],
            'discount' => $result['discount'],
            'coupon' => $result['coupon'] ? (new CouponResource($result['coupon']))->resolve($request) : null,
        ], $result['message'], $result['valid'] ? 200 : 422);
    }

    public function unboxGift(): JsonResponse
    {
        $reward = $this->couponService->unboxGiftReward();

        return $this->successResponse([
            'code' => $reward['coupon']->code,
            'percent' => (int) round($reward['coupon']->value),
            'badge' => $reward['badge'],
            'vip' => $reward['vip'],
            'title' => $reward['title'],
            'subtitle' => $reward['subtitle'],
            'expiresAt' => $reward['expiresAtTimestamp'],
        ], 'مبروك! تم فتح صندوق الهدية بنجاح');
    }
}
