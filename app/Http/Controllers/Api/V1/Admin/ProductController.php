<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Enums\ProductStatus;
use App\DTOs\Catalog\ProductDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Catalog\StoreProductRequest;
use App\Http\Requests\Api\V1\Catalog\UpdateProductPriceRequest;
use App\Http\Requests\Api\V1\Catalog\UpdateProductRequest;
use App\Http\Requests\Api\V1\Catalog\UpdateProductStatusRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Services\Catalog\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ProductService $productService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'category', 'search', 'featured', 'in_stock', 'sort_by', 'sort_dir', 'per_page']);
        $products = $this->productService->list($filters, onlyApproved: false);

        return $this->paginatedOrCollectionResponse($products, ProductResource::class, 'تم جلب المنتجات بنجاح');
    }

    public function show(string $identifier): JsonResponse
    {
        $product = $this->productService->findOrFail($identifier, onlyApproved: false);

        return $this->resourceResponse(new ProductResource($product), 'تم جلب بيانات المنتج بنجاح');
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $dto = ProductDTO::fromArray($request->validated(), $request->file('image_file'));
        $product = $this->productService->create($dto);

        return $this->resourceResponse(new ProductResource($product), 'تمت إضافة المنتج بنجاح', 201);
    }

    public function update(UpdateProductRequest $request, string $identifier): JsonResponse
    {
        $dto = ProductDTO::fromArray($request->validated(), $request->file('image_file'));
        $product = $this->productService->update($identifier, $dto);

        return $this->resourceResponse(new ProductResource($product), 'تم تحديث المنتج بنجاح');
    }

    public function updatePrice(UpdateProductPriceRequest $request, string $identifier): JsonResponse
    {
        $validated = $request->validated();
        $hasOldPrice = array_key_exists('old_price', $validated);
        $oldPrice = $hasOldPrice && $validated['old_price'] !== null ? (float) $validated['old_price'] : null;
        $hasCostPrice = array_key_exists('cost_price', $validated);
        $costPrice = $hasCostPrice && $validated['cost_price'] !== null ? (float) $validated['cost_price'] : 0.0;

        $product = $this->productService->updatePrice(
            identifier: $identifier,
            price: (float) $validated['price'],
            oldPrice: $oldPrice,
            updateOldPrice: $hasOldPrice,
            costPrice: $costPrice,
            updateCostPrice: $hasCostPrice,
        );

        return $this->resourceResponse(new ProductResource($product), 'تم تحديث السعر وانعكس فوراً في المتجر');
    }

    public function updateStatus(UpdateProductStatusRequest $request, string $identifier): JsonResponse
    {
        $status = ProductStatus::from((string) $request->validated()['status']);
        $product = $this->productService->updateStatus($identifier, $status);

        return $this->resourceResponse(new ProductResource($product), 'تم تحديث حالة عرض المنتج بنجاح');
    }

    public function destroy(string $identifier): JsonResponse
    {
        $this->productService->delete($identifier);

        return $this->successResponse(null, 'تم حذف المنتج بنجاح');
    }
}
