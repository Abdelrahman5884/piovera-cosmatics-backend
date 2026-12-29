<?php

namespace App\Http\Requests\Api\V1\Orders;

use App\Http\Requests\Api\V1\BaseApiRequest;

class ConfirmDeliveryRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'note' => ['nullable', 'string', 'max:500'],
            'actor' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'confirmationCode' => ['nullable', 'string', 'max:255'],
            'confirmation_code' => ['nullable', 'string', 'max:255'],
            'scannedCode' => ['nullable', 'string', 'max:500'],
            'scanned_code' => ['nullable', 'string', 'max:500'],
            'verificationMethod' => ['nullable', 'string', 'in:barcode_scan,manual_code,phone'],
            'verification_method' => ['nullable', 'string', 'in:barcode_scan,manual_code,phone'],
        ];
    }
}
