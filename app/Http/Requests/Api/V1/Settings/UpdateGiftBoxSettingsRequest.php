<?php

namespace App\Http\Requests\Api\V1\Settings;

use App\Http\Requests\Api\V1\BaseApiRequest;
use Illuminate\Validation\Rule;

class UpdateGiftBoxSettingsRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'mode' => ['required', 'string', Rule::in(['range', 'fixed'])],
            'min_percent' => ['required', 'integer', 'min:1', 'max:90'],
            'max_percent' => ['required', 'integer', 'min:1', 'max:90', 'gte:min_percent'],
            'fixed_percent' => ['required', 'integer', 'min:1', 'max:90'],
            'offer_duration_minutes' => ['required', 'integer', 'min:1', 'max:10080'],
            'coupon_validity_minutes' => ['required', 'integer', 'min:1', 'max:10080'],
            'min_order' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'max_percent.gte' => 'أعلى نسبة خصم يجب أن تكون أكبر من أو تساوي أقل نسبة خصم',
            'min_percent.min' => 'نسبة الخصم يجب أن تكون بين 1% و 90%',
            'max_percent.max' => 'نسبة الخصم يجب أن تكون بين 1% و 90%',
            'fixed_percent.min' => 'نسبة الخصم يجب أن تكون بين 1% و 90%',
            'fixed_percent.max' => 'نسبة الخصم يجب أن تكون بين 1% و 90%',
            'offer_duration_minutes.min' => 'مدة العرض يجب أن تكون دقيقة واحدة على الأقل',
            'coupon_validity_minutes.min' => 'مدة صلاحية الكود يجب أن تكون دقيقة واحدة على الأقل',
        ];
    }
}
