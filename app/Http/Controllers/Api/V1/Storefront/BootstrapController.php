<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BundleResource;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Http\Resources\Api\V1\FaqResource;
use App\Http\Resources\Api\V1\ProductResource;
use App\Http\Resources\Api\V1\ReviewResource;
use App\Services\Settings\StoreSettingsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BootstrapController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly StoreSettingsService $settingsService,
    ) {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $payload = $this->settingsService->getStorefrontBootstrap();

        return $this->successResponse([
            'categories' => CategoryResource::collection($payload['categories'])->resolve($request),
            'products' => ProductResource::collection($payload['products'])->resolve($request),
            'bundles' => BundleResource::collection($payload['bundles'])->resolve($request),
            'reviews' => ReviewResource::collection($payload['reviews'])->resolve($request),
            'faqs' => FaqResource::collection($payload['faqs'])->resolve($request),
            'settings' => $payload['settings'],
        ], 'تم تحميل بيانات المتجر بنجاح');
    }
}
