<?php

namespace App\DTOs\Orders;

readonly class ConfirmDeliveryDTO
{
    public function __construct(
        public int $rating = 5,
        public ?string $note = null,
        public string $actor = 'العميلة (تأكيد استلام)',
        public ?string $phoneVerification = null,
    ) {
    }
}
