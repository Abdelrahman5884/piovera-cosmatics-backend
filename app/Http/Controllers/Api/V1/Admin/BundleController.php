<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\DTOs\Catalog\BundleDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Catalog\StoreBundleRequest;
use App\Http\Requests\Api\V1\Catalog\UpdateBundleRequest;
use App\Http\Resources\Api\V1\BundleResource;
use App\Services\Catalog\BundleService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class BundleController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly BundleService $bundleService,
    ) {
    }

    public function index(): JsonResponse
    {
        $bundles = $this->bundleService->list(onlyActive: false);

        return $this->paginatedOrCollectionResponse($bundles, BundleResource::class, 'تم جلب الباقات بنجاح');
    }

    public function show(string $identifier): JsonResponse
    {
        $bundle = $this->bundleService->findOrFail($identifier, onlyActive: false);

        return $this->resourceResponse(new BundleResource($bundle), 'تم جلب تفاصيل الباقة بنجاح');
    }

    public function store(StoreBundleRequest $request): JsonResponse
    {
        $dto = BundleDTO::fromArray($request->validated(), $request->file('image_file'));
        $bundle = $this->bundleService->create($dto);

        return $this->resourceResponse(new BundleResource($bundle), 'تمت إضافة الباقة بنجاح', 201);
    }

    public function update(UpdateBundleRequest $request, string $identifier): JsonResponse
    {
        $dto = BundleDTO::fromArray($request->validated(), $request->file('image_file'));
        $bundle = $this->bundleService->update($identifier, $dto);

        return $this->resourceResponse(new BundleResource($bundle), 'تم تحديث الباقة بنجاح');
    }

    public function destroy(string $identifier): JsonResponse
    {
        $this->bundleService->delete($identifier);

        return $this->successResponse(null, 'تم حذف الباقة بنجاح');
    }
}
