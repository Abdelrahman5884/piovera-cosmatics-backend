<?php

namespace App\DTOs\Content;

readonly class ReviewDTO
{
    public function __construct(
        public ?int $productId = null,
        public ?string $customerName = null,
        public ?string $city = null,
        public ?int $rating = null,
        public ?string $productLabel = null,
        public ?string $comment = null,
        public ?bool $isVerified = null,
        public ?bool $isApproved = null,
        public ?string $displayDate = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            productId: isset($data['product_id']) && $data['product_id'] !== '' ? (int) $data['product_id'] : null,
            customerName: array_key_exists('name', $data) ? trim((string) $data['name']) : null,
            city: array_key_exists('city', $data) ? trim((string) ($data['city'] ?? '')) : null,
            rating: array_key_exists('rating', $data) ? min(5, max(1, (int) $data['rating'])) : null,
            productLabel: array_key_exists('product', $data) ? trim((string) ($data['product'] ?? '')) : null,
            comment: array_key_exists('text', $data) ? trim((string) $data['text']) : null,
            isVerified: array_key_exists('verified', $data) ? (bool) $data['verified'] : null,
            isApproved: array_key_exists('is_approved', $data) ? (bool) $data['is_approved'] : null,
            displayDate: array_key_exists('date', $data) ? trim((string) ($data['date'] ?? '')) : null,
        );
    }
}
