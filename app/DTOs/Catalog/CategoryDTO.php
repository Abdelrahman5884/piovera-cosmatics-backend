<?php

namespace App\DTOs\Catalog;

readonly class CategoryDTO
{
    public function __construct(
        public ?string $name = null,
        public ?string $slug = null,
        public ?string $description = null,
        public ?int $sortOrder = null,
        public ?bool $visible = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: array_key_exists('name', $data) ? trim((string) $data['name']) : null,
            slug: array_key_exists('slug', $data) && $data['slug'] !== null ? trim((string) $data['slug']) : null,
            description: array_key_exists('description', $data) ? (string) ($data['description'] ?? '') : null,
            sortOrder: array_key_exists('order', $data) && $data['order'] !== null ? (int) $data['order'] : null,
            visible: array_key_exists('visible', $data) ? (bool) $data['visible'] : null,
        );
    }
}
