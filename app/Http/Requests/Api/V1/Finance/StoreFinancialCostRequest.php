<?php

namespace App\Http\Requests\Api\V1\Finance;

use App\Http\Requests\Api\V1\BaseApiRequest;
use App\Models\FinancialCost;
use Illuminate\Validation\Rule;

class StoreFinancialCostRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:200'],
            'category' => ['required', 'string', Rule::in(FinancialCost::CATEGORIES)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'date' => ['nullable', 'date'],
            'cost_date' => ['nullable', 'date'],
            'is_recurring' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'يرجى إدخال عنوان التكلفة أو المصروف',
            'category.required' => 'يرجى اختيار تصنيف التكلفة',
            'amount.required' => 'يرجى إدخال قيمة التكلفة',
            'amount.min' => 'قيمة التكلفة يجب أن تكون أكبر من صفر',
        ];
    }
}
