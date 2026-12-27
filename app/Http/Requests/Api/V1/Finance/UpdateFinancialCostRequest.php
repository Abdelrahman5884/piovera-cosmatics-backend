<?php

namespace App\Http\Requests\Api\V1\Finance;

use App\Http\Requests\Api\V1\BaseApiRequest;
use App\Models\FinancialCost;
use Illuminate\Validation\Rule;

class UpdateFinancialCostRequest extends BaseApiRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'min:2', 'max:200'],
            'category' => ['sometimes', 'string', Rule::in(FinancialCost::CATEGORIES)],
            'amount' => ['sometimes', 'numeric', 'min:0.01'],
            'date' => ['sometimes', 'nullable', 'date'],
            'cost_date' => ['sometimes', 'nullable', 'date'],
            'is_recurring' => ['sometimes', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
