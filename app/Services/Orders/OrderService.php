<?php

namespace App\Services\Orders;

use App\Domain\Enums\ActivityEntity;
use App\Domain\Enums\OrderStatus;
use App\Domain\Enums\PaymentMethod;
use App\Domain\Enums\ProductStatus;
use App\Domain\Exceptions\BusinessRuleException;
use App\Domain\Exceptions\InsufficientStockException;
use App\Domain\Exceptions\InvalidOrderTransitionException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\DTOs\Audit\ActivityLogDTO;
use App\DTOs\Orders\ConfirmDeliveryDTO;
use App\DTOs\Orders\CreateOrderDTO;
use App\Models\Order;
use App\Models\Product;
use App\Repositories\Contracts\BundleRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\SettingRepositoryInterface;
use App\Repositories\Contracts\ShippingZoneRepositoryInterface;
use App\Services\Audit\ActivityLogService;
use App\Services\Catalog\ProductService;
use App\Services\Content\ReviewService;
use App\Services\Marketing\CouponService;
use App\Services\Media\MediaStorageService;
use App\Services\Notifications\AdminNotificationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly ProductRepositoryInterface $products,
        private readonly BundleRepositoryInterface $bundles,
        private readonly ShippingZoneRepositoryInterface $shippingZones,
        private readonly SettingRepositoryInterface $settings,
        private readonly CouponService $couponService,
        private readonly ProductService $productService,
        private readonly MediaStorageService $mediaStorage,
        private readonly ActivityLogService $activityLog,
        private readonly AdminNotificationService $notifications,
        private readonly ReviewService $reviewService,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return Collection<int, Order>|LengthAwarePaginator<int, Order>
     */
    public function listForAdmin(array $filters = []): Collection|LengthAwarePaginator
    {
        return $this->orders->filter($filters);
    }

    /**
     * Public tracking lookup strictly scoped to exact order code, exact customer phone, or saved customer codes/phones.
     *
     * @param list<string> $orderCodes
     * @param list<string> $phones
     * @return Collection<int, Order>
     */
    public function track(?string $query = null, ?string $status = null, array $orderCodes = [], array $phones = []): Collection
    {
        return $this->orders->track($query, $status, $orderCodes, $phones);
    }

    public function findOrFail(int|string $identifier): Order
    {
        $order = $this->orders->findByIdentifier($identifier);
        if (! $order) {
            throw new ResourceNotFoundException('الطلب المطلوب غير موجود');
        }

        return $order;
    }

    /**
     * Place a new order with strict server-side pricing, coupon, shipping, and stock verification.
     */
    public function create(CreateOrderDTO $dto): Order
    {
        if ($dto->items === []) {
            throw new BusinessRuleException('سلة المشتريات فارغة، يرجى إضافة منتج واحد على الأقل', 'EMPTY_CART');
        }

        return DB::transaction(function () use ($dto): Order {
            $preparedItems = [];
            $subtotal = 0.0;
            $requiredStockByProductId = [];

            foreach ($dto->items as $itemInput) {
                $qty = max(1, $itemInput->quantity);
                $bundle = null;
                $product = null;

                if ($itemInput->isBundle) {
                    $bundle = $this->bundles->findByIdentifier($itemInput->identifier);
                } else {
                    $product = $this->products->findByIdentifier($itemInput->identifier);
                    // Fallback: check if caller passed a bundle code without explicitly setting isBundle=true
                    if (! $product) {
                        $bundle = $this->bundles->findByIdentifier($itemInput->identifier);
                    }
                }

                if ($bundle) {
                    if (! $bundle->is_active) {
                        throw new BusinessRuleException(sprintf('الباقة "%s" غير متاحة حالياً', $bundle->name), 'BUNDLE_UNAVAILABLE');
                    }

                    $bundleProductIds = $bundle->products->pluck('id')->all();
                    foreach ($bundle->products as $bundleProduct) {
                        $pivotQty = (int) ($bundleProduct->pivot->quantity ?? 1);
                        $requiredStockByProductId[$bundleProduct->id] = ($requiredStockByProductId[$bundleProduct->id] ?? 0) + ($qty * $pivotQty);
                    }

                    $lineTotal = round($bundle->price * $qty, 2);
                    $subtotal += $lineTotal;

                    $preparedItems[] = [
                        'product_id' => null,
                        'bundle_id' => $bundle->id,
                        'item_code' => $bundle->code,
                        'name' => $bundle->name,
                        'unit_price' => $bundle->price,
                        'quantity' => $qty,
                        'line_total' => $lineTotal,
                        'image' => $bundle->image,
                        'is_bundle' => true,
                        'bundle_product_ids' => $bundleProductIds,
                    ];

                    continue;
                }

                if (! $product) {
                    throw new ResourceNotFoundException(sprintf('المنتج (%s) غير موجود', (string) $itemInput->identifier));
                }

                if ($product->status !== ProductStatus::APPROVED) {
                    throw new BusinessRuleException(sprintf('المنتج "%s" غير متاح للشراء حالياً', $product->name), 'PRODUCT_UNAVAILABLE');
                }

                $requiredStockByProductId[$product->id] = ($requiredStockByProductId[$product->id] ?? 0) + $qty;

                $lineTotal = round($product->price * $qty, 2);
                $subtotal += $lineTotal;

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'bundle_id' => null,
                    'item_code' => $product->code,
                    'name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                    'image' => $product->image,
                    'is_bundle' => false,
                    'bundle_product_ids' => [],
                ];
            }

            // Validate available inventory before accepting the order
            if ($requiredStockByProductId !== []) {
                $productsMap = $this->products->findManyForUpdate(array_keys($requiredStockByProductId))->keyBy('id');
                foreach ($requiredStockByProductId as $productId => $neededQty) {
                    /** @var Product|null $productModel */
                    $productModel = $productsMap->get($productId);
                    if (! $productModel || $productModel->stock < $neededQty) {
                        $name = $productModel?->name ?? 'المنتج';
                        $available = $productModel?->stock ?? 0;
                        throw new InsufficientStockException(
                            sprintf('الكمية المطلوبة من "%s" غير متوفرة حالياً (المتاح: %d)', $name, $available),
                            ['product_id' => $productId, 'available' => $available, 'requested' => $neededQty]
                        );
                    }
                }
            }

            // Validate & apply coupon server-side
            $discount = 0.0;
            $coupon = null;
            if ($dto->couponCode !== null && $dto->couponCode !== '') {
                $validated = $this->couponService->validateOrFail($dto->couponCode, $subtotal);
                $coupon = $validated['coupon'];
                $discount = $validated['discount'];
            }

            // Resolve shipping zone & free-shipping threshold server-side
            $shippingZone = $this->shippingZones->findByIdentifierOrName($dto->governorate);
            $freeThreshold = (float) $this->settings->getValue('free_shipping_threshold', 1200);
            $qualifiesFreeShipping = $freeThreshold > 0 && $subtotal >= $freeThreshold;
            $baseShippingFee = $shippingZone ? (float) $shippingZone->fee : 70.0;
            $shippingFee = $qualifiesFreeShipping ? 0.0 : $baseShippingFee;

            $total = max(0.0, round($subtotal - $discount + $shippingFee, 2));

            // Store payment transfer receipt (multipart upload OR base64 data URI)
            $storedReceipt = $this->mediaStorage->storeImage(
                $dto->receiptFile,
                $dto->receiptImage,
                'receipts',
                $dto->receiptName
            );

            $orderCode = $this->orders->generateNextOrderCode();

            $orderAttributes = [
                'order_code' => $orderCode,
                'status' => OrderStatus::PENDING,
                'stock_deducted' => false,
                'customer_name' => $dto->fullName,
                'customer_phone' => $dto->phone,
                'customer_backup_phone' => $dto->backupPhone,
                'shipping_zone_id' => $shippingZone?->id,
                'governorate' => $shippingZone?->name ?? $dto->governorate,
                'city' => $dto->city,
                'address' => $dto->address,
                'notes' => $dto->notes,
                'subtotal' => round($subtotal, 2),
                'discount' => round($discount, 2),
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'shipping_fee' => round($shippingFee, 2),
                'total' => $total,
                'payment_method' => $dto->paymentMethod,
                'payment_sender_identifier' => $dto->senderIdentifier,
                'payment_receipt_path' => $storedReceipt['path'],
                'payment_receipt_name' => $storedReceipt['name'],
            ];

            if ($this->hasDeliveryConfirmationCodeColumn()) {
                $orderAttributes['delivery_confirmation_code'] = Order::generateDeliveryConfirmationCode();
            }

            $order = $this->orders->create($orderAttributes);

            foreach ($preparedItems as $itemAttributes) {
                $order->items()->create($itemAttributes);
            }

            if ($coupon) {
                $this->couponService->incrementUsage($coupon);
            }

            $created = $order->load('items');

            if ($dto->reviewComment !== null && mb_strlen(trim($dto->reviewComment)) >= 2) {
                $customerReview = $this->reviewService->createFromOrder(
                    $created,
                    $dto->reviewComment,
                    $dto->reviewRating
                );
                $created->setRelation('review', $customerReview);
                $created->setAttribute('expose_review_edit_token', true);
            }

            DB::afterCommit(function () use ($created): void {
                $this->notifications->notifyNewOrder($created);
            });

            return $created;
        });
    }

    /**
     * Add additional items and a new payment transfer receipt onto an existing pending or approved order,
     * preserving the customer's existing shipping details and original payment receipt.
     *
     * @param array<string, mixed> $data
     */
    public function addItems(int|string $identifier, array $data, ?UploadedFile $receiptFile = null): Order
    {
        $rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];
        if ($rawItems === []) {
            throw new BusinessRuleException('يرجى اختيار منتج واحد على الأقل لإضافته للطلب', 'EMPTY_ADDON_ITEMS');
        }

        return DB::transaction(function () use ($identifier, $data, $rawItems, $receiptFile): Order {
            $order = $this->findForUpdateOrFail($identifier);
            $oldStatus = $order->status;

            if (! in_array($oldStatus, [OrderStatus::PENDING, OrderStatus::APPROVED], true)) {
                throw new InvalidOrderTransitionException(
                    'يمكن إضافة منتجات فقط للطلبات التي ما زالت قيد المراجعة أو تم تأكيدها قبل الشحن'
                );
            }

            // Verify phone matches the order's customer phone
            $cleanInputPhone = $this->normalizePhoneDigits((string) ($data['phone'] ?? ''));
            $cleanPrimary = $this->normalizePhoneDigits((string) $order->customer_phone);
            $cleanBackup = $this->normalizePhoneDigits((string) ($order->customer_backup_phone ?? ''));
            if (
                $cleanInputPhone === '' ||
                ($cleanInputPhone !== $cleanPrimary && ($cleanBackup === '' || $cleanInputPhone !== $cleanBackup))
            ) {
                throw new BusinessRuleException('رقم الهاتف لا يطابق بيانات هذا الطلب', 'PHONE_VERIFICATION_FAILED');
            }

            // Resolve & price newly added products/bundles
            $preparedNewItems = [];
            $addedSubtotal = 0.0;
            $requiredStockByProductId = [];

            foreach ($rawItems as $itemInput) {
                $itemIdentifier = $itemInput['id'] ?? $itemInput['product_id'] ?? $itemInput['bundle_id'];
                $qty = max(1, (int) ($itemInput['quantity'] ?? 1));
                $isBundle = (bool) ($itemInput['is_bundle'] ?? false);

                $bundle = null;
                $product = null;

                if ($isBundle) {
                    $bundle = $this->bundles->findByIdentifier($itemIdentifier);
                } else {
                    $product = $this->products->findByIdentifier($itemIdentifier);
                    if (! $product) {
                        $bundle = $this->bundles->findByIdentifier($itemIdentifier);
                    }
                }

                if ($bundle) {
                    if (! $bundle->is_active) {
                        throw new BusinessRuleException(sprintf('الباقة "%s" غير متاحة حالياً', $bundle->name), 'BUNDLE_UNAVAILABLE');
                    }

                    $bundleProductIds = $bundle->products->pluck('id')->all();
                    foreach ($bundle->products as $bundleProduct) {
                        $pivotQty = (int) ($bundleProduct->pivot->quantity ?? 1);
                        $requiredStockByProductId[$bundleProduct->id] =
                            ($requiredStockByProductId[$bundleProduct->id] ?? 0) + ($qty * $pivotQty);
                    }

                    $lineTotal = round($bundle->price * $qty, 2);
                    $addedSubtotal += $lineTotal;

                    $preparedNewItems[] = [
                        'product_id' => null,
                        'bundle_id' => $bundle->id,
                        'item_code' => $bundle->code,
                        'name' => $bundle->name,
                        'unit_price' => $bundle->price,
                        'quantity' => $qty,
                        'line_total' => $lineTotal,
                        'image' => $bundle->image,
                        'is_bundle' => true,
                        'bundle_product_ids' => $bundleProductIds,
                    ];

                    continue;
                }

                if (! $product) {
                    throw new ResourceNotFoundException(sprintf('المنتج (%s) غير موجود', (string) $itemIdentifier));
                }

                if ($product->status !== ProductStatus::APPROVED) {
                    throw new BusinessRuleException(sprintf('المنتج "%s" غير متاح للشراء حالياً', $product->name), 'PRODUCT_UNAVAILABLE');
                }

                $requiredStockByProductId[$product->id] = ($requiredStockByProductId[$product->id] ?? 0) + $qty;

                $lineTotal = round($product->price * $qty, 2);
                $addedSubtotal += $lineTotal;

                $preparedNewItems[] = [
                    'product_id' => $product->id,
                    'bundle_id' => null,
                    'item_code' => $product->code,
                    'name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                    'image' => $product->image,
                    'is_bundle' => false,
                    'bundle_product_ids' => [],
                ];
            }

            // Validate stock availability for the newly added quantities
            if ($requiredStockByProductId !== []) {
                $productsMap = $this->products->findManyForUpdate(array_keys($requiredStockByProductId))->keyBy('id');
                foreach ($requiredStockByProductId as $productId => $neededQty) {
                    /** @var Product|null $productModel */
                    $productModel = $productsMap->get($productId);
                    if (! $productModel || $productModel->stock < $neededQty) {
                        $name = $productModel?->name ?? 'المنتج';
                        $available = $productModel?->stock ?? 0;
                        throw new InsufficientStockException(
                            sprintf('الكمية المطلوبة من "%s" غير متوفرة حالياً (المتاح: %d)', $name, $available),
                            ['product_id' => $productId, 'available' => $available, 'requested' => $neededQty]
                        );
                    }
                }
            }

            // Store the new transfer payment screenshot
            $paymentData = is_array($data['payment'] ?? null) ? $data['payment'] : [];
            $paymentMethod = PaymentMethod::from((string) $paymentData['method']);
            $senderIdentifier = trim((string) $paymentData['sender_identifier']);
            $receiptImage = isset($paymentData['receipt_image']) && is_string($paymentData['receipt_image'])
                ? $paymentData['receipt_image']
                : null;
            $receiptName = isset($paymentData['receipt_name']) ? (string) $paymentData['receipt_name'] : null;

            $storedReceipt = $this->mediaStorage->storeImage(
                $receiptFile,
                $receiptImage,
                'receipts',
                $receiptName
            );

            // If stock was previously deducted on approval, restore existing items' stock so re-approval deducts full order cleanly once
            if ($order->stock_deducted) {
                $this->productService->restoreStockForOrderItems($order->items);
            }

            // Merge or append new items to the order
            foreach ($preparedNewItems as $newItem) {
                $existingItem = $order->items->first(static function ($item) use ($newItem): bool {
                    if ((bool) $item->is_bundle !== (bool) $newItem['is_bundle']) {
                        return false;
                    }
                    if ($newItem['is_bundle']) {
                        return $item->bundle_id !== null && (int) $item->bundle_id === (int) $newItem['bundle_id'];
                    }

                    return $item->product_id !== null && (int) $item->product_id === (int) $newItem['product_id'];
                });

                if ($existingItem && abs((float) $existingItem->unit_price - (float) $newItem['unit_price']) < 0.01) {
                    $mergedQty = (int) $existingItem->quantity + (int) $newItem['quantity'];
                    $existingItem->update([
                        'quantity' => $mergedQty,
                        'line_total' => round((float) $existingItem->unit_price * $mergedQty, 2),
                    ]);
                } else {
                    $order->items()->create($newItem);
                }
            }

            $itemsSummary = collect($preparedNewItems)
                ->map(static fn (array $i): string => sprintf('%s × %d', $i['name'], $i['quantity']))
                ->implode('، ');

            $addedSubtotal = round($addedSubtotal, 2);
            $newSubtotal = round((float) $order->subtotal + $addedSubtotal, 2);
            $newTotal = max(0.0, round($newSubtotal - (float) $order->discount + (float) $order->shipping_fee, 2));

            $updateAttributes = [
                'subtotal' => $newSubtotal,
                'total' => $newTotal,
                'status' => OrderStatus::PENDING,
                'stock_deducted' => false,
                'rejection_reason' => null,
            ];

            if ($this->hasAdditionalPaymentsColumn()) {
                $existingAdditional = is_array($order->additional_payments) ? $order->additional_payments : [];
                $existingAdditional[] = [
                    'id' => 'pay-'.Str::lower(Str::random(8)),
                    'method' => $paymentMethod->value,
                    'methodLabel' => $paymentMethod->label(),
                    'senderIdentifier' => $senderIdentifier,
                    'receiptImage' => $storedReceipt['path'],
                    'receiptName' => $storedReceipt['name'],
                    'addedAmount' => $addedSubtotal,
                    'itemsSummary' => $itemsSummary,
                    'addedAt' => now()->toISOString(),
                ];
                $updateAttributes['additional_payments'] = $existingAdditional;
            }

            $updated = $this->orders->update($order, $updateAttributes);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::ORDER,
                action: 'إضافة منتجات على الطلب',
                summary: sprintf(
                    'أضافت %s (%s) على الطلب %s بقيمة +%s ج.م مع إيصال تحويل جديد',
                    $updated->customer_name,
                    $itemsSummary,
                    $updated->order_code,
                    number_format($addedSubtotal, 0)
                ),
                entityId: $updated->order_code,
                oldValue: $oldStatus->labelAr(),
                newValue: OrderStatus::PENDING->labelAr(),
                actor: $updated->customer_name,
            ));

            $loaded = $updated->fresh(['items', 'review']) ?? $updated->load('items');

            DB::afterCommit(function () use ($loaded, $addedSubtotal, $itemsSummary): void {
                $this->notifications->notifyOrderAddon($loaded, $addedSubtotal, $itemsSummary);
            });

            return $loaded;
        });
    }

    public function approve(int|string $identifier): Order
    {
        return DB::transaction(function () use ($identifier): Order {
            $order = $this->findForUpdateOrFail($identifier);
            $oldStatus = $order->status;

            if ($oldStatus === OrderStatus::DELIVERED) {
                throw new InvalidOrderTransitionException('لا يمكن إعادة طلب تم استلامه إلى حالة التأكيد');
            }

            if (! $order->stock_deducted) {
                $this->productService->deductStockForOrderItems($order->items, strict: false);
            }

            $updated = $this->orders->update($order, [
                'status' => OrderStatus::APPROVED,
                'rejection_reason' => null,
                'stock_deducted' => true,
                'approved_at' => $order->approved_at ?? now(),
            ]);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::ORDER,
                action: 'تأكيد طلب',
                summary: sprintf('تمت الموافقة على الطلب %s (%s) وخصم المخزون', $updated->order_code, $updated->customer_name),
                entityId: $updated->order_code,
                oldValue: $oldStatus->labelAr(),
                newValue: OrderStatus::APPROVED->labelAr(),
            ));

            $loaded = $updated->load('items');

            DB::afterCommit(function () use ($loaded): void {
                $this->notifications->notifyOrderApproved($loaded);
            });

            return $loaded;
        });
    }

    public function markShipped(int|string $identifier): Order
    {
        return DB::transaction(function () use ($identifier): Order {
            $order = $this->findForUpdateOrFail($identifier);
            $oldStatus = $order->status;

            if ($oldStatus === OrderStatus::DELIVERED) {
                throw new InvalidOrderTransitionException('الطلب تم استلامه بالفعل');
            }

            if (! $order->stock_deducted) {
                $this->productService->deductStockForOrderItems($order->items, strict: false);
            }

            $updated = $this->orders->update($order, [
                'status' => OrderStatus::SHIPPED,
                'rejection_reason' => null,
                'stock_deducted' => true,
                'approved_at' => $order->approved_at ?? now(),
                'shipped_at' => $order->shipped_at ?? now(),
            ]);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::ORDER,
                action: 'شحن طلب',
                summary: sprintf('تم تحديث حالة الطلب %s إلى تم الشحن', $updated->order_code),
                entityId: $updated->order_code,
                oldValue: $oldStatus->labelAr(),
                newValue: OrderStatus::SHIPPED->labelAr(),
            ));

            $loaded = $updated->load('items');

            DB::afterCommit(function () use ($loaded): void {
                $this->notifications->notifyOrderApproved($loaded);
            });

            return $loaded;
        });
    }

    public function confirmDelivery(int|string $identifier, ConfirmDeliveryDTO $dto, bool $isAdminAction = false): Order
    {
        return DB::transaction(function () use ($identifier, $dto, $isAdminAction): Order {
            $order = $this->findForUpdateOrFail($identifier);
            $oldStatus = $order->status;

            if ($oldStatus === OrderStatus::REJECTED) {
                throw new InvalidOrderTransitionException('لا يمكن تأكيد استلام طلب مرفوض');
            }

            if (! $isAdminAction) {
                if (! in_array($oldStatus, [OrderStatus::APPROVED, OrderStatus::SHIPPED], true)) {
                    throw new InvalidOrderTransitionException('يمكن تأكيد الاستلام فقط للطلبات المؤكدة أو المشحونة');
                }

                $rawVerificationInput = trim((string) ($dto->scannedCode ?? $dto->confirmationCode ?? ''));
                $expectedCode = strtoupper($order->resolveDeliveryConfirmationCode());

                if ($rawVerificationInput !== '') {
                    $parsed = $this->parseDeliveryVerificationInput($rawVerificationInput);
                    $expectedOrderCode = strtoupper(trim((string) $order->order_code));

                    if ($parsed['orderCode'] !== null && $parsed['orderCode'] !== $expectedOrderCode) {
                        throw new BusinessRuleException(
                            'هذا الباركود يخص طلباً آخر ولا يطابق هذا الطلب',
                            'BARCODE_ORDER_MISMATCH'
                        );
                    }

                    $candidateCode = strtoupper(trim((string) ($parsed['confirmationCode'] ?? '')));

                    if ($expectedCode !== '') {
                        if ($candidateCode === '' || ! hash_equals($expectedCode, $candidateCode)) {
                            throw new BusinessRuleException(
                                'كود تأكيد الاستلام أو الباركود غير صحيح، يرجى التأكد من الفاتورة',
                                'INVALID_CONFIRMATION_CODE'
                            );
                        }
                    } elseif ($parsed['orderCode'] !== $expectedOrderCode) {
                        throw new BusinessRuleException(
                            'كود تأكيد الاستلام أو الباركود غير صحيح',
                            'INVALID_CONFIRMATION_CODE'
                        );
                    }
                } elseif ($dto->phoneVerification !== null && trim($dto->phoneVerification) !== '') {
                    $cleanInput = preg_replace('/\D+/', '', $dto->phoneVerification) ?? '';
                    $cleanPrimary = preg_replace('/\D+/', '', (string) $order->customer_phone) ?? '';
                    $cleanBackup = preg_replace('/\D+/', '', (string) ($order->customer_backup_phone ?? '')) ?? '';
                    if ($cleanInput !== $cleanPrimary && ($cleanBackup === '' || $cleanInput !== $cleanBackup)) {
                        throw new BusinessRuleException('رقم الهاتف لا يطابق بيانات هذا الطلب', 'PHONE_VERIFICATION_FAILED');
                    }
                } else {
                    throw new BusinessRuleException(
                        'يرجى مسح باركود الفاتورة أو إدخال كود تأكيد الاستلام',
                        'CONFIRMATION_CODE_REQUIRED'
                    );
                }
            }

            if (! $order->stock_deducted) {
                $this->productService->deductStockForOrderItems($order->items, strict: false);
            }

            $cleanNote = $dto->note !== null ? trim($dto->note) : null;

            $updated = $this->orders->update($order, [
                'status' => OrderStatus::DELIVERED,
                'rejection_reason' => null,
                'stock_deducted' => true,
                'approved_at' => $order->approved_at ?? now(),
                'shipped_at' => $order->shipped_at ?? now(),
                'delivered_at' => now(),
                'delivery_rating' => min(5, max(1, $dto->rating)),
                'delivery_note' => $cleanNote !== '' ? $cleanNote : null,
            ]);

            $methodSuffix = match ($dto->verificationMethod) {
                'barcode_scan' => ' [مسح الباركود]',
                'manual_code' => ' [كود التأكيد]',
                default => '',
            };
            $noteSuffix = $cleanNote ? sprintf(' — "%s"', $cleanNote) : '';
            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::ORDER,
                action: 'تأكيد استلام الطلب',
                summary: sprintf('تم تأكيد استلام الطلب %s (%s)%s%s', $updated->order_code, $updated->customer_name, $methodSuffix, $noteSuffix),
                entityId: $updated->order_code,
                oldValue: $oldStatus->labelAr(),
                newValue: OrderStatus::DELIVERED->labelAr(),
                actor: $isAdminAction ? null : $dto->actor,
            ));

            $loaded = $updated->load('items');

            DB::afterCommit(function () use ($loaded): void {
                $this->notifications->notifyOrderApproved($loaded);
            });

            return $loaded;
        });
    }

    public function refuseDelivery(
        int|string $identifier,
        string $reason,
        ?string $phoneVerification = null,
        ?string $actor = null
    ): Order {
        return DB::transaction(function () use ($identifier, $reason, $phoneVerification, $actor): Order {
            $order = $this->findForUpdateOrFail($identifier);
            $oldStatus = $order->status;

            if (! in_array($oldStatus, [OrderStatus::APPROVED, OrderStatus::SHIPPED], true)) {
                throw new InvalidOrderTransitionException('يمكن رفض الاستلام فقط للطلبات المؤكدة أو المشحونة');
            }

            if ($phoneVerification !== null && trim($phoneVerification) !== '') {
                $cleanInput = preg_replace('/\D+/', '', $phoneVerification) ?? '';
                $cleanPrimary = preg_replace('/\D+/', '', (string) $order->customer_phone) ?? '';
                $cleanBackup = preg_replace('/\D+/', '', (string) ($order->customer_backup_phone ?? '')) ?? '';
                if ($cleanInput !== $cleanPrimary && ($cleanBackup === '' || $cleanInput !== $cleanBackup)) {
                    throw new BusinessRuleException('رقم الهاتف لا يطابق بيانات هذا الطلب', 'PHONE_VERIFICATION_FAILED');
                }
            }

            $cleanReason = trim($reason);
            $formattedReason = str_starts_with($cleanReason, 'رفض عند الاستلام:')
                ? $cleanReason
                : sprintf('رفض عند الاستلام: %s', $cleanReason);

            if ($order->stock_deducted) {
                $this->productService->restoreStockForOrderItems($order->items);
            }

            $updated = $this->orders->update($order, [
                'status' => OrderStatus::REJECTED,
                'rejection_reason' => $formattedReason,
                'stock_deducted' => false,
            ]);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::ORDER,
                action: 'رفض الاستلام من العميلة',
                summary: sprintf('رفضت العميلة استلام الطلب %s (%s): %s', $updated->order_code, $updated->customer_name, $cleanReason),
                entityId: $updated->order_code,
                oldValue: $oldStatus->labelAr(),
                newValue: OrderStatus::REJECTED->labelAr(),
                actor: $actor ?: 'العميلة (رفض عند الاستلام)',
            ));

            $loaded = $updated->load('items');

            DB::afterCommit(function () use ($loaded, $cleanReason): void {
                $this->notifications->notifyDeliveryRefused($loaded, $cleanReason);
            });

            return $loaded;
        });
    }

    public function reject(int|string $identifier, string $reason): Order
    {
        return DB::transaction(function () use ($identifier, $reason): Order {
            $order = $this->findForUpdateOrFail($identifier);
            $oldStatus = $order->status;
            $cleanReason = trim($reason);

            if ($order->stock_deducted) {
                $this->productService->restoreStockForOrderItems($order->items);
            }

            $updated = $this->orders->update($order, [
                'status' => OrderStatus::REJECTED,
                'rejection_reason' => $cleanReason,
                'stock_deducted' => false,
            ]);

            $this->activityLog->record(new ActivityLogDTO(
                entity: ActivityEntity::ORDER,
                action: 'رفض طلب',
                summary: sprintf('تم رفض الطلب %s: %s', $updated->order_code, $cleanReason),
                entityId: $updated->order_code,
                oldValue: $oldStatus->labelAr(),
                newValue: OrderStatus::REJECTED->labelAr(),
            ));

            $loaded = $updated->load('items');

            DB::afterCommit(function () use ($loaded): void {
                $this->notifications->notifyOrderApproved($loaded);
            });

            return $loaded;
        });
    }

    /**
     * Build UTF-8 BOM Excel-compatible CSV content for all confirmed orders.
     *
     * @return array{filename: string, content: string, count: int}
     */
    public function exportApprovedCsv(): array
    {
        $orders = $this->orders->getConfirmedOrders();

        $headers = [
            'كود الطلب',
            'التاريخ',
            'الحالة',
            'اسم العميلة',
            'رقم الهاتف',
            'هاتف احتياطي',
            'المحافظة',
            'المدينة / المنطقة',
            'العنوان التفصيلي',
            'المنتجات',
            'طريقة الدفع',
            'مرسل التحويل',
            'المجموع الفرعي',
            'الخصم',
            'الشحن',
            'الإجمالي (ج.م)',
            'ملاحظات',
        ];

        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, "\xEF\xBB\xBF"); // UTF-8 BOM for Arabic Excel compatibility
        fputcsv($stream, $headers);

        foreach ($orders as $order) {
            $itemsSummary = $order->items
                ->map(static fn ($item) => sprintf('%s × %d', $item->name, $item->quantity))
                ->implode(' | ');

            fputcsv($stream, [
                $order->order_code,
                $order->created_at?->format('Y-m-d H:i') ?? '',
                $order->status->labelAr(),
                $order->customer_name,
                $order->customer_phone,
                $order->customer_backup_phone ?: '-',
                $order->governorate,
                $order->city,
                $order->address,
                $itemsSummary,
                $order->payment_method === PaymentMethod::INSTAPAY ? 'InstaPay' : 'Vodafone Cash',
                $order->payment_sender_identifier,
                $order->subtotal,
                $order->discount,
                $order->shipping_fee,
                $order->total,
                $order->notes ?: '-',
            ]);
        }

        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        return [
            'filename' => sprintf('piovera-approved-orders-%s.csv', now()->format('Y-m-d')),
            'content' => $csv,
            'count' => $orders->count(),
        ];
    }

    private function hasDeliveryConfirmationCodeColumn(): bool
    {
        static $cached = null;
        if ($cached === null || app()->runningUnitTests()) {
            try {
                $cached = Schema::hasColumn('orders', 'delivery_confirmation_code');
            } catch (\Throwable) {
                $cached = false;
            }
        }

        return $cached;
    }

    private function hasAdditionalPaymentsColumn(): bool
    {
        static $cached = null;
        if ($cached === null || app()->runningUnitTests()) {
            try {
                $cached = Schema::hasColumn('orders', 'additional_payments');
            } catch (\Throwable) {
                $cached = false;
            }
        }

        return $cached;
    }

    private function normalizePhoneDigits(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '20') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }

        return strlen($digits) >= 10 ? $digits : '';
    }

    private function findForUpdateOrFail(int|string $identifier): Order
    {
        $order = $this->orders->findByIdentifierForUpdate($identifier);
        if (! $order) {
            throw new ResourceNotFoundException('الطلب المطلوب غير موجود');
        }

        return $order;
    }

    /**
     * Parse raw barcode, QR URL, or manual confirmation code input.
     * Supports:
     * - "482916"
     * - "PV-1001-482916" / "PV-1001|482916" / "PV-1001:482916"
     * - "https://.../track?code=PV-1001&verify=482916"
     *
     * @return array{orderCode: ?string, confirmationCode: ?string}
     */
    private function parseDeliveryVerificationInput(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return ['orderCode' => null, 'confirmationCode' => null];
        }

        // URL format (QR code scan)
        if (str_contains($trimmed, '://') || str_contains($trimmed, 'code=') || str_contains($trimmed, 'verify=')) {
            $queryString = parse_url($trimmed, PHP_URL_QUERY);
            if (is_string($queryString) && $queryString !== '') {
                parse_str($queryString, $params);
                $orderCode = isset($params['code']) ? strtoupper(trim((string) $params['code'])) : null;
                $verify = isset($params['verify'])
                    ? strtoupper(trim((string) $params['verify']))
                    : (isset($params['token']) ? strtoupper(trim((string) $params['token'])) : null);

                return [
                    'orderCode' => $orderCode !== '' ? $orderCode : null,
                    'confirmationCode' => $verify !== '' ? $verify : null,
                ];
            }
        }

        $upper = strtoupper($trimmed);

        // Structured barcode format: PV-1001-482916, PV-1001|482916, PV-1001:482916, INV-PV-1001-482916
        if (preg_match('/^(?:INV-)?(PV-\d+)[\-\|:\/]([A-Z0-9]{4,16})$/', $upper, $matches) === 1) {
            return [
                'orderCode' => $matches[1],
                'confirmationCode' => $matches[2],
            ];
        }

        // Plain order code only (PV-1001 or INV-PV-1001)
        if (preg_match('/^(?:INV-)?(PV-\d+)$/', $upper, $matches) === 1) {
            return [
                'orderCode' => $matches[1],
                'confirmationCode' => null,
            ];
        }

        // Plain confirmation code (e.g., 6 digits like 482916, strip spaces/dashes)
        $cleanCode = preg_replace('/[\s\-]+/', '', $upper) ?? $upper;

        return [
            'orderCode' => null,
            'confirmationCode' => $cleanCode !== '' ? $cleanCode : null,
        ];
    }
}
