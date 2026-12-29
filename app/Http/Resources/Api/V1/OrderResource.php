<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAdminContext = $request->is('api/v1/admin/*') && (bool) $request->user()?->isAdmin();
        $deliveryCode = $this->resource->resolveDeliveryConfirmationCode();

        return [
            'id' => $this->id,
            'orderCode' => $this->order_code,
            'deliveryConfirmationCode' => $isAdminContext ? ($deliveryCode ?? '') : null,
            'barcodeValue' => $isAdminContext && $deliveryCode
                ? sprintf('%s-%s', $this->order_code, $deliveryCode)
                : null,
            'requiresConfirmationCode' => $deliveryCode !== null,
            'createdAt' => $this->created_at?->toISOString(),
            'status' => $this->status?->value ?? (string) $this->status,
            'statusLabel' => $this->status?->labelAr(),
            'rejectionReason' => $this->rejection_reason ?? '',
            'approvedAt' => $this->approved_at?->toISOString() ?? '',
            'shippedAt' => $this->shipped_at?->toISOString() ?? '',
            'deliveredAt' => $this->delivered_at?->toISOString() ?? '',
            'deliveryRating' => (int) ($this->delivery_rating ?? 0),
            'deliveryNote' => $this->delivery_note ?? '',
            'customer' => [
                'fullName' => $this->customer_name,
                'phone' => $this->customer_phone,
                'backupPhone' => $this->customer_backup_phone ?? '',
                'governorate' => $this->governorate,
                'city' => $this->city,
                'address' => $this->address,
                'notes' => $this->notes ?? '',
            ],
            'items' => OrderItemResource::collection($this->whenLoaded('items'))->resolve($request),
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'couponCode' => $this->coupon_code ?? '',
            'shippingFee' => (float) $this->shipping_fee,
            'total' => (float) $this->total,
            'payment' => [
                'method' => $this->payment_method?->value ?? (string) $this->payment_method,
                'methodLabel' => $this->payment_method?->label(),
                'senderIdentifier' => $this->payment_sender_identifier,
                'receiptImage' => $this->payment_receipt_path ?? '',
                'receiptName' => $this->payment_receipt_name ?? '',
                'additionalPayments' => is_array($this->additional_payments) ? $this->additional_payments : [],
            ],
            'customerReview' => $this->whenLoaded('review', function () use ($request) {
                if (! $this->review) {
                    return null;
                }
                $exposeToken = (bool) $this->resource->getAttribute('expose_review_edit_token');

                return (new ReviewResource($this->review, includeEditToken: $exposeToken))->resolve($request);
            }),
        ];
    }
}
