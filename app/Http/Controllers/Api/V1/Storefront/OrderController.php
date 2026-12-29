<?php

namespace App\Http\Controllers\Api\V1\Storefront;

use App\DTOs\Orders\ConfirmDeliveryDTO;
use App\DTOs\Orders\CreateOrderDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Orders\AddOrderItemsRequest;
use App\Http\Requests\Api\V1\Orders\ConfirmDeliveryRequest;
use App\Http\Requests\Api\V1\Orders\RefuseDeliveryRequest;
use App\Http\Requests\Api\V1\Orders\StoreOrderRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Services\Orders\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly OrderService $orderService,
    ) {
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $receiptFile = $request->file('receipt_file') ?? $request->file('payment.receipt_file');
        $dto = CreateOrderDTO::fromArray($request->validated(), $receiptFile);
        $order = $this->orderService->create($dto);

        return $this->resourceResponse(
            new OrderResource($order),
            sprintf('تم استلام طلبك بنجاح! كود الطلب: %s', $order->order_code),
            201
        );
    }

    public function track(Request $request): JsonResponse
    {
        $query = $request->query('q', $request->query('code'));
        $status = $request->query('status');

        $rawCodes = $request->query('codes');
        $orderCodes = is_array($rawCodes)
            ? array_values(array_filter(array_map('strval', $rawCodes)))
            : (is_string($rawCodes) && trim($rawCodes) !== ''
                ? array_values(array_filter(array_map('trim', explode(',', $rawCodes))))
                : []);

        $rawPhones = $request->query('phones');
        $phones = is_array($rawPhones)
            ? array_values(array_filter(array_map('strval', $rawPhones)))
            : (is_string($rawPhones) && trim($rawPhones) !== ''
                ? array_values(array_filter(array_map('trim', explode(',', $rawPhones))))
                : []);

        $orders = $this->orderService->track(
            query: is_string($query) ? $query : null,
            status: is_string($status) ? $status : null,
            orderCodes: $orderCodes,
            phones: $phones,
        );

        return $this->paginatedOrCollectionResponse($orders, OrderResource::class, 'تم جلب نتائج تتبع الطلبات');
    }

    public function show(string $identifier): JsonResponse
    {
        $order = $this->orderService->findOrFail($identifier);

        return $this->resourceResponse(new OrderResource($order), 'تم جلب تفاصيل الطلب بنجاح');
    }

    public function addItems(AddOrderItemsRequest $request, string $identifier): JsonResponse
    {
        $receiptFile = $request->file('receipt_file') ?? $request->file('payment.receipt_file');
        $order = $this->orderService->addItems($identifier, $request->validated(), $receiptFile);

        return $this->resourceResponse(
            new OrderResource($order),
            sprintf('تمت إضافة المنتجات وإرسال الإيصال الجديد على الطلب %s بنجاح', $order->order_code)
        );
    }

    public function confirmDelivery(ConfirmDeliveryRequest $request, string $identifier): JsonResponse
    {
        $validated = $request->validated();
        $dto = new ConfirmDeliveryDTO(
            rating: (int) ($validated['rating'] ?? 5),
            note: $validated['note'] ?? null,
            actor: $validated['actor'] ?? 'العميلة (تأكيد استلام)',
            phoneVerification: $validated['phone'] ?? null,
            confirmationCode: $validated['confirmationCode'] ?? $validated['confirmation_code'] ?? null,
            scannedCode: $validated['scannedCode'] ?? $validated['scanned_code'] ?? null,
            verificationMethod: $validated['verificationMethod'] ?? $validated['verification_method'] ?? null,
        );

        $order = $this->orderService->confirmDelivery($identifier, $dto, isAdminAction: false);

        return $this->resourceResponse(new OrderResource($order), 'شكراً لكِ! تم تأكيد استلام الطلب بنجاح');
    }

    public function refuseDelivery(RefuseDeliveryRequest $request, string $identifier): JsonResponse
    {
        $validated = $request->validated();
        $order = $this->orderService->refuseDelivery(
            identifier: $identifier,
            reason: (string) $validated['reason'],
            phoneVerification: $validated['phone'] ?? null,
            actor: $validated['actor'] ?? 'العميلة (رفض عند الاستلام)',
        );

        return $this->resourceResponse(new OrderResource($order), 'تم تسجيل رفض استلام الطلب وإبلاغ الإدارة');
    }
}
