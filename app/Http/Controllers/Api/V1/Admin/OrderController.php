<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\DTOs\Orders\ConfirmDeliveryDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Orders\ConfirmDeliveryRequest;
use App\Http\Requests\Api\V1\Orders\RejectOrderRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Services\Orders\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OrderController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly OrderService $orderService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'status',
            'payment_method',
            'governorate',
            'date',
            'from_date',
            'to_date',
            'search',
            'per_page',
        ]);

        $orders = $this->orderService->listForAdmin($filters);

        return $this->paginatedOrCollectionResponse($orders, OrderResource::class, 'تم جلب الطلبات بنجاح');
    }

    public function show(string $identifier): JsonResponse
    {
        $order = $this->orderService->findOrFail($identifier);

        return $this->resourceResponse(new OrderResource($order), 'تم جلب تفاصيل الطلب بنجاح');
    }

    public function approve(string $identifier): JsonResponse
    {
        $order = $this->orderService->approve($identifier);

        return $this->resourceResponse(new OrderResource($order), 'تم تأكيد الطلب وخصم المخزون تلقائياً');
    }

    public function ship(string $identifier): JsonResponse
    {
        $order = $this->orderService->markShipped($identifier);

        return $this->resourceResponse(new OrderResource($order), 'تم تحديث حالة الطلب إلى تم الشحن');
    }

    public function deliver(ConfirmDeliveryRequest $request, string $identifier): JsonResponse
    {
        $validated = $request->validated();
        $dto = new ConfirmDeliveryDTO(
            rating: (int) ($validated['rating'] ?? 5),
            note: $validated['note'] ?? null,
            actor: $request->user()?->name ?: 'Super Admin',
        );

        $order = $this->orderService->confirmDelivery($identifier, $dto, isAdminAction: true);

        return $this->resourceResponse(new OrderResource($order), 'تم تأكيد استلام الطلب بنجاح');
    }

    public function reject(RejectOrderRequest $request, string $identifier): JsonResponse
    {
        $order = $this->orderService->reject($identifier, (string) $request->validated()['reason']);

        return $this->resourceResponse(new OrderResource($order), 'تم رفض الطلب وحفظ السبب للعميلة');
    }

    public function exportCsv(): Response
    {
        $export = $this->orderService->exportApprovedCsv();

        return response($export['content'], 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $export['filename']),
            'X-Exported-Count' => (string) $export['count'],
        ]);
    }
}
