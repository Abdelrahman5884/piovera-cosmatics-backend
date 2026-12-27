<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\DTOs\Settings\PaymentSettingsDTO;
use App\DTOs\Settings\ShippingSettingsDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Settings\UpdateGiftBoxSettingsRequest;
use App\Http\Requests\Api\V1\Settings\UpdatePaymentSettingsRequest;
use App\Http\Requests\Api\V1\Settings\UpdateShippingSettingsRequest;
use App\Services\Settings\StoreSettingsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StoreSettingsService $settingsService,
    ) {
    }

    public function show(): JsonResponse
    {
        return $this->successResponse(
            $this->settingsService->getSettings(onlyActiveZones: false),
            'تم جلب إعدادات المتجر بنجاح'
        );
    }

    public function updatePayment(UpdatePaymentSettingsRequest $request): JsonResponse
    {
        $settings = $this->settingsService->updatePaymentSettings(
            PaymentSettingsDTO::fromArray($request->validated())
        );

        return $this->successResponse($settings, 'تم تحديث بيانات التحويل بنجاح');
    }

    public function updateShipping(UpdateShippingSettingsRequest $request): JsonResponse
    {
        $settings = $this->settingsService->updateShippingSettings(
            ShippingSettingsDTO::fromArray($request->validated())
        );

        return $this->successResponse($settings, 'تم حفظ أسعار الشحن والحد الأدنى للشحن المجاني');
    }

    public function updateGiftBox(UpdateGiftBoxSettingsRequest $request): JsonResponse
    {
        $settings = $this->settingsService->updateGiftBoxSettings($request->validated());

        return $this->successResponse($settings, 'تم حفظ إعدادات صندوق الهدايا بنجاح');
    }
}
