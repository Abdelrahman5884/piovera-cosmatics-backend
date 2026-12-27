<?php

namespace App\DTOs\Catalog;

use App\Domain\Enums\ProductStatus;
use Illuminate\Http\UploadedFile;

readonly class ProductDTO
{
    /**
     * @param list<string>|null $ingredients
     * @param list<string>|null $usageSteps
     * @param list<string>|null $gallery
     */
    public function __construct(
        public ?string $name = null,
        public ?string $englishName = null,
        public int|string|null $categoryIdentifier = null,
        public ?string $shortDescription = null,
        public ?string $fullDescription = null,
        public ?float $price = null,
        public ?float $oldPrice = null,
        public bool $hasOldPrice = false,
        public ?float $costPrice = null,
        public bool $hasCostPrice = false,
        public ?int $stock = null,
        public ?string $size = null,
        public ?string $hairType = null,
        public ?array $ingredients = null,
        public ?array $usageSteps = null,
        public ?string $image = null,
        public ?UploadedFile $imageFile = null,
        public ?array $gallery = null,
        public ?string $badge = null,
        public ?ProductStatus $status = null,
        public ?bool $featured = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data, ?UploadedFile $imageFile = null): self
    {
        $hasOldPrice = array_key_exists('old_price', $data);
        $oldPrice = $hasOldPrice && $data['old_price'] !== null && $data['old_price'] !== ''
            ? (float) $data['old_price']
            : null;

        $hasCostPrice = array_key_exists('cost_price', $data);
        $costPrice = $hasCostPrice && $data['cost_price'] !== null && $data['cost_price'] !== ''
            ? max(0.0, (float) $data['cost_price'])
            : 0.0;

        $status = null;
        if (array_key_exists('status', $data) && $data['status'] !== null) {
            $status = $data['status'] instanceof ProductStatus
                ? $data['status']
                : ProductStatus::from((string) $data['status']);
        }

        return new self(
            name: array_key_exists('name', $data) ? trim((string) $data['name']) : null,
            englishName: array_key_exists('english_name', $data) ? trim((string) ($data['english_name'] ?? '')) : null,
            categoryIdentifier: $data['category_id'] ?? null,
            shortDescription: array_key_exists('short_description', $data) ? trim((string) ($data['short_description'] ?? '')) : null,
            fullDescription: array_key_exists('full_description', $data) ? trim((string) ($data['full_description'] ?? '')) : null,
            price: array_key_exists('price', $data) ? (float) $data['price'] : null,
            oldPrice: $oldPrice,
            hasOldPrice: $hasOldPrice,
            costPrice: $hasCostPrice ? $costPrice : null,
            hasCostPrice: $hasCostPrice,
            stock: array_key_exists('stock', $data) ? max(0, (int) $data['stock']) : null,
            size: array_key_exists('size', $data) ? trim((string) ($data['size'] ?? '')) : null,
            hairType: array_key_exists('hair_type', $data) ? trim((string) ($data['hair_type'] ?? '')) : null,
            ingredients: array_key_exists('ingredients', $data) ? self::normalizeLines($data['ingredients']) : null,
            usageSteps: array_key_exists('usage', $data) ? self::normalizeLines($data['usage']) : null,
            image: array_key_exists('image', $data) && is_string($data['image']) ? trim($data['image']) : null,
            imageFile: $imageFile,
            gallery: array_key_exists('gallery', $data) && is_array($data['gallery'])
                ? array_values(array_filter(array_map('strval', $data['gallery'])))
                : null,
            badge: array_key_exists('badge', $data) ? trim((string) ($data['badge'] ?? '')) : null,
            status: $status,
            featured: array_key_exists('featured', $data) ? (bool) $data['featured'] : null,
        );
    }

    /**
     * @return list<string>
     */
    private static function normalizeLines(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map(static fn ($v) => trim((string) $v), $value)));
        }

        $lines = preg_split('/\r\n|\r|\n/', (string) $value) ?: [];

        return array_values(array_filter(array_map('trim', $lines)));
    }
}
