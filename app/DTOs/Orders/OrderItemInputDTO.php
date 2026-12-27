<?php

namespace App\DTOs\Orders;

readonly class OrderItemInputDTO
{
    public function __construct(
        public int|string $identifier,
        public int $quantity,
        public bool $isBundle = false,
    ) {
    }
}
