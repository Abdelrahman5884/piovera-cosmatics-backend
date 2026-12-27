<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\DTOs\Catalog\CategoryDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Catalog\ReorderCategoriesRequest;
use App\Http\Requests\Api\V1\Catalog\StoreCategoryRequest;
use App\Http\Requests\Api\V1\Catalog\UpdateCategoryRequest;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Services\Catalog\CategoryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CategoryService $categoryService,
    ) {
    }

    public function index(): JsonResponse
    {
        $categories = $this->categoryService->list(onlyVisible: false, withCounts: true);

        return $this->paginatedOrCollectionResponse($categories, CategoryResource::class, 'تم جلب التصنيفات بنجاح');
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->categoryService->create(CategoryDTO::fromArray($request->validated()));

        return $this->resourceResponse(new CategoryResource($category), 'تمت إضافة التصنيف بنجاح', 201);
    }

    public function update(UpdateCategoryRequest $request, string $identifier): JsonResponse
    {
        $category = $this->categoryService->update($identifier, CategoryDTO::fromArray($request->validated()));

        return $this->resourceResponse(new CategoryResource($category), 'تم حفظ تعديلات التصنيف بنجاح');
    }

    public function reorder(ReorderCategoriesRequest $request): JsonResponse
    {
        $categories = $this->categoryService->reorder($request->validated()['ordered_ids']);

        return $this->paginatedOrCollectionResponse($categories, CategoryResource::class, 'تم تحديث ترتيب التصنيفات بنجاح');
    }

    public function destroy(string $identifier): JsonResponse
    {
        $this->categoryService->delete($identifier);

        return $this->successResponse(null, 'تم حذف التصنيف بنجاح');
    }
}
