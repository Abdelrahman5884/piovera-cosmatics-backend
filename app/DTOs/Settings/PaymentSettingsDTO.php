<?php

namespace App\DTOs\Settings;

readonly class PaymentSettingsDTO
{
    public function __construct(
        public string $vodafoneCashNumber,
        public string $vodafoneCashName,
        public string $instaPayHandle,
        public string $instaPayNumber,
        public string $instaPayName,
        public string $instaPayLink,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            vodafoneCashNumber: trim((string) ($data['vodafone_cash_number'] ?? '')),
            vodafoneCashName: trim((string) ($data['vodafone_cash_name'] ?? '')),
            instaPayHandle: trim((string) ($data['instapay_handle'] ?? '')),
            instaPayNumber: trim((string) ($data['instapay_number'] ?? '')),
            instaPayName: trim((string) ($data['instapay_name'] ?? '')),
            instaPayLink: trim((string) ($data['instapay_link'] ?? '')),
        );
    }
}
