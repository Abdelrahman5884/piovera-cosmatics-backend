<?php

namespace App\DTOs\Settings;

readonly class ShippingSettingsDTO
{
    /**
     * @param list<array{id?: int|string, code?: string, name?: string, fee: float, is_active?: bool}> $zones
     */
    public function __construct(
        public float $freeShippingThreshold,
        public array $zones,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $zones = [];
        foreach ($data['shipping_zones'] as $zone) {
            $zones[] = [
                'id' => $zone['id'] ?? null,
                'code' => $zone['code'] ?? null,
                'name' => isset($zone['name']) ? trim((string) $zone['name']) : null,
                'fee' => max(0.0, (float) ($zone['fee'] ?? 0)),
                'is_active' => array_key_exists('is_active', $zone) ? (bool) $zone['is_active'] : true,
            ];
        }

        return new self(
            freeShippingThreshold: max(0.0, (float) ($data['free_shipping_threshold'] ?? 0)),
            zones: $zones,
        );
    }
}
