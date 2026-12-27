<?php

namespace App\DTOs\Catalog;

use Illuminate\Http\UploadedFile;

readonly class BundleDTO
{
    /**
     * @param list<int|string>|null $productIdentifiers
     */
    public function __construct(
        public ?string $name = null,
        public ?string $subtitle = null,
        public ?string $description = null,
        public ?float $price = null,
        public ?float $oldPrice = null,
        public bool $hasOldPrice = false,
        public ?string $badge = null,
        public ?bool $highlight = null,
        public ?bool $isActive = null,
        public ?int $sortOrder = null,
        public ?string $image = null,
        public ?UploadedFile $imageFile = null,
        public ?array $productIdentifiers = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data, ?UploadedFile $imageFile = null): self
    {
        $hasOldPrice = array_key_exists('old_price', $data);

        return new self(
            name: array_key_exists('name', $data) ? trim((string) $data['name']) : null,
            subtitle: array_key_exists('subtitle', $data) ? trim((string) ($data['subtitle'] ?? '')) : null,
            description: array_key_exists('description', $data) ? trim((string) ($data['description'] ?? '')) : null,
            price: array_key_exists('price', $data) ? (float) $data['price'] : null,
            oldPrice: $hasOldPrice && $data['old_price'] !== null && $data['old_price'] !== '' ? (float) $data['old_price'] : null,
            hasOldPrice: $hasOldPrice,
            badge: array_key_exists('badge', $data) ? trim((string) ($data['badge'] ?? '')) : null,
            highlight: array_key_exists('highlight', $data) ? (bool) $data['highlight'] : null,
            isActive: array_key_exists('is_active', $data) ? (bool) $data['is_active'] : null,
            sortOrder: array_key_exists('sort_order', $data) ? (int) $data['sort_order'] : null,
            image: array_key_exists('image', $data) && is_string($data['image']) ? trim($data['image']) : null,
            imageFile: $imageFile,
            productIdentifiers: array_key_exists('product_ids', $data) && is_array($data['product_ids'])
                ? array_values($data['product_ids'])
                : null,
        );
    }
}
