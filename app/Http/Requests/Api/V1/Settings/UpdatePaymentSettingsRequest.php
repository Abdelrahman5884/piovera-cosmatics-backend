<?php

namespace App\Http\Requests\Api\V1\Settings;

use App\Http\Requests\Api\V1\BaseApiRequest;

class UpdatePaymentSettingsRequest extends BaseApiRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        // Also support camelCase variants like instaPayHandle -> insta_pay_handle
        $aliases = [
            'insta_pay_handle' => 'instapay_handle',
            'insta_pay_number' => 'instapay_number',
            'insta_pay_name' => 'instapay_name',
            'insta_pay_link' => 'instapay_link',
        ];

        $merges = [];
        foreach ($aliases as $from => $to) {
            if ($this->has($from) && ! $this->has($to)) {
                $merges[$to] = $this->input($from);
            }
        }

        if ($merges !== []) {
            $this->merge($merges);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'vodafone_cash_number' => ['required', 'string', 'min:6', 'max:32'],
            'vodafone_cash_name' => ['nullable', 'string', 'max:150'],
            'instapay_handle' => ['required', 'string', 'min:3', 'max:150'],
            'instapay_number' => ['nullable', 'string', 'max:32'],
            'instapay_name' => ['nullable', 'string', 'max:150'],
            'instapay_link' => ['nullable', 'url', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vodafone_cash_number.required' => 'يرجى إدخال رقم محفظة فودافون كاش',
            'instapay_handle.required' => 'يرجى إدخال حساب إنستاباي',
            'instapay_link.url' => 'رابط إنستاباي يجب أن يكون رابطاً صحيحاً',
        ];
    }
}
