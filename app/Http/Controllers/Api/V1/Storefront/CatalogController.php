<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\BundleResource;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Http\Resources\Api\V1\ProductResource;
use App\Services\Catalog\BundleService;
use App\Services\Catalog\CategoryService;
use App\Services\Catalog\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CategoryService $categoryService,
        private readonly ProductService $productService,
        private readonly BundleService $bundleService,
    ) {
    }

    public function categories(): JsonResponse
    {
        $categories = $this->categoryService->list(onlyVisible: true, withCounts: true);

        return $this->paginatedOrCollectionResponse($categories, CategoryResource::class, 'تم جلب التصنيفات بنجاح');
    }

    public function products(Request $request): JsonResponse
    {
        $filters = $request->only(['category', 'search', 'featured', 'in_stock', 'sort_by', 'sort_dir', 'per_page']);
        $products = $this->productService->list($filters, onlyApproved: true);

        return $this->paginatedOrCollectionResponse($products, ProductResource::class, 'تم جلب المنتجات بنجاح');
    }

    public function showProduct(string $identifier): JsonResponse
    {
        $product = $this->productService->findOrFail($identifier, onlyApproved: true);

        return $this->resourceResponse(new ProductResource($product), 'تم جلب تفاصيل المنتج بنجاح');
    }

    public function bundles(): JsonResponse
    {
        $bundles = $this->bundleService->list(onlyActive: true);

        return $this->paginatedOrCollectionResponse($bundles, BundleResource::class, 'تم جلب الباقات بنجاح');
    }

    public function showBundle(string $identifier): JsonResponse
    {
        $bundle = $this->bundleService->findOrFail($identifier, onlyActive: true);

        return $this->resourceResponse(new BundleResource($bundle), 'تم جلب تفاصيل الباقة بنجاح');
    }
}
