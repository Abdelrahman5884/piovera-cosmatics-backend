<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\DTOs\Content\FaqDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Content\StoreFaqRequest;
use App\Http\Requests\Api\V1\Content\UpdateFaqRequest;
use App\Http\Resources\Api\V1\FaqResource;
use App\Services\Content\FaqService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class FaqController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly FaqService $faqService,
    ) {
    }

    public function index(): JsonResponse
    {
        $faqs = $this->faqService->list(onlyActive: false);

        return $this->paginatedOrCollectionResponse($faqs, FaqResource::class, 'تم جلب الأسئلة الشائعة بنجاح');
    }

    public function store(StoreFaqRequest $request): JsonResponse
    {
        $faq = $this->faqService->create(FaqDTO::fromArray($request->validated()));

        return $this->resourceResponse(new FaqResource($faq), 'تمت إضافة السؤال بنجاح', 201);
    }

    public function update(UpdateFaqRequest $request, int $id): JsonResponse
    {
        $faq = $this->faqService->update($id, FaqDTO::fromArray($request->validated()));

        return $this->resourceResponse(new FaqResource($faq), 'تم تحديث السؤال بنجاح');
    }

    public function destroy(int $id): JsonResponse
    {
        $this->faqService->delete($id);

        return $this->successResponse(null, 'تم حذف السؤال بنجاح');
    }
}
