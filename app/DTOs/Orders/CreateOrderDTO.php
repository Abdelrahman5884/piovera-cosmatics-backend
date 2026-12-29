<?php

namespace App\DTOs\Orders;

use App\Domain\Enums\PaymentMethod;
use Illuminate\Http\UploadedFile;

readonly class CreateOrderDTO
{
    /**
     * @param list<OrderItemInputDTO> $items
     */
    public function __construct(
        public string $fullName,
        public string $phone,
        public ?string $backupPhone,
        public string $governorate,
        public string $city,
        public string $address,
        public ?string $notes,
        public array $items,
        public ?string $couponCode,
        public PaymentMethod $paymentMethod,
        public string $senderIdentifier,
        public ?string $receiptImage = null,
        public ?UploadedFile $receiptFile = null,
        public ?string $receiptName = null,
        public ?string $reviewComment = null,
        public int $reviewRating = 5,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data, ?UploadedFile $receiptFile = null): self
    {
        $items = [];
        foreach ($data['items'] as $item) {
            $items[] = new OrderItemInputDTO(
                identifier: $item['id'] ?? $item['product_id'] ?? $item['bundle_id'],
                quantity: max(1, (int) ($item['quantity'] ?? 1)),
                isBundle: (bool) ($item['is_bundle'] ?? false),
            );
        }

        return new self(
            fullName: trim((string) $data['customer']['full_name']),
            phone: trim((string) $data['customer']['phone']),
            backupPhone: isset($data['customer']['backup_phone']) && trim((string) $data['customer']['backup_phone']) !== ''
                ? trim((string) $data['customer']['backup_phone'])
                : null,
            governorate: trim((string) $data['customer']['governorate']),
            city: trim((string) $data['customer']['city']),
            address: trim((string) $data['customer']['address']),
            notes: isset($data['customer']['notes']) && trim((string) $data['customer']['notes']) !== ''
                ? trim((string) $data['customer']['notes'])
                : null,
            items: $items,
            couponCode: isset($data['coupon_code']) && trim((string) $data['coupon_code']) !== ''
                ? strtoupper(trim((string) $data['coupon_code']))
                : null,
            paymentMethod: PaymentMethod::from((string) $data['payment']['method']),
            senderIdentifier: trim((string) $data['payment']['sender_identifier']),
            receiptImage: isset($data['payment']['receipt_image']) && is_string($data['payment']['receipt_image'])
                ? $data['payment']['receipt_image']
                : null,
            receiptFile: $receiptFile,
            receiptName: isset($data['payment']['receipt_name']) ? (string) $data['payment']['receipt_name'] : null,
            reviewComment: isset($data['review']) && is_array($data['review'])
                ? (trim((string) ($data['review']['text'] ?? $data['review']['comment'] ?? '')) ?: null)
                : null,
            reviewRating: isset($data['review']['rating'])
                ? min(5, max(1, (int) $data['review']['rating']))
                : 5,
        );
    }
}
