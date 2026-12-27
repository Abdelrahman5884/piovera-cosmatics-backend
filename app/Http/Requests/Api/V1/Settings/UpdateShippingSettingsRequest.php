<?php

namespace App\Http\Requests\Api\V1\Settings;

use App\Http\Requests\Api\V1\BaseApiRequest;

class UpdateShippingSettingsRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'free_shipping_threshold' => ['required', 'numeric', 'min:0'],
            'shipping_zones' => ['required', 'array', 'min:1'],
            'shipping_zones.*.id' => ['nullable'],
            'shipping_zones.*.code' => ['nullable', 'string', 'max:64'],
            'shipping_zones.*.name' => ['nullable', 'string', 'max:120'],
            'shipping_zones.*.fee' => ['required', 'numeric', 'min:0'],
            'shipping_zones.*.is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'free_shipping_threshold.required' => 'يرجى تحديد الحد الأدنى للشحن المجاني',
            'shipping_zones.required' => 'يرجى إرسال قائمة أسعار الشحن للمحافظات',
        ];
    }
}
