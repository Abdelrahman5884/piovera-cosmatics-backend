<?php

namespace App\DTOs\Marketing;

use App\Domain\Enums\CouponType;

readonly class CouponDTO
{
    public function __construct(
        public ?string $code = null,
        public ?CouponType $type = null,
        public ?float $value = null,
        public ?float $minOrder = null,
        public ?int $maxUses = null,
        public bool $hasMaxUses = false,
        public ?bool $active = null,
        public ?bool $isGiftCoupon = null,
        public ?int $giftWeight = null,
        public ?string $expiresAt = null,
        public bool $hasExpiresAt = false,
        public ?string $description = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $type = null;
        if (array_key_exists('type', $data) && $data['type'] !== null) {
            $type = $data['type'] instanceof CouponType
                ? $data['type']
                : CouponType::from((string) $data['type']);
        }

        return new self(
            code: array_key_exists('code', $data) ? strtoupper(trim((string) $data['code'])) : null,
            type: $type,
            value: array_key_exists('value', $data) ? (float) $data['value'] : null,
            minOrder: array_key_exists('min_order', $data) ? max(0, (float) $data['min_order']) : null,
            maxUses: array_key_exists('max_uses', $data) && $data['max_uses'] !== null && $data['max_uses'] !== ''
                ? (int) $data['max_uses']
                : null,
            hasMaxUses: array_key_exists('max_uses', $data),
            active: array_key_exists('active', $data) ? (bool) $data['active'] : null,
            isGiftCoupon: array_key_exists('is_gift_coupon', $data) ? (bool) $data['is_gift_coupon'] : null,
            giftWeight: array_key_exists('gift_weight', $data) ? max(0, (int) $data['gift_weight']) : null,
            expiresAt: array_key_exists('expires_at', $data) && $data['expires_at'] !== ''
                ? (string) $data['expires_at']
                : null,
            hasExpiresAt: array_key_exists('expires_at', $data),
            description: array_key_exists('description', $data) ? trim((string) ($data['description'] ?? '')) : null,
        );
    }
}
