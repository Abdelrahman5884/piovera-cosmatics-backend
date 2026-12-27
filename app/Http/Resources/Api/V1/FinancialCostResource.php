<?php

namespace App\Http\Resources\Api\V1;

use App\Models\FinancialCost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FinancialCost
 */
class FinancialCostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->code,
            'numericId' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'category' => $this->category,
            'amount' => (float) $this->amount,
            'date' => $this->cost_date?->format('Y-m-d') ?? '',
            'isRecurring' => (bool) $this->is_recurring,
            'notes' => $this->notes ?? '',
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }
}
