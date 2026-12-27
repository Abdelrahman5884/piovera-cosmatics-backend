<?php

namespace App\DTOs\Content;

readonly class FaqDTO
{
    public function __construct(
        public ?string $question = null,
        public ?string $answer = null,
        public ?int $sortOrder = null,
        public ?bool $isActive = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            question: array_key_exists('question', $data) ? trim((string) $data['question']) : null,
            answer: array_key_exists('answer', $data) ? trim((string) $data['answer']) : null,
            sortOrder: array_key_exists('order', $data) ? (int) $data['order'] : null,
            isActive: array_key_exists('is_active', $data) ? (bool) $data['is_active'] : null,
        );
    }
}
