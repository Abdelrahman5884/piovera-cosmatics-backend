<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Enums\ActivityEntity;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\DTOs\Audit\ActivityLogDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Finance\StoreFinancialCostRequest;
use App\Http\Requests\Api\V1\Finance\UpdateFinancialCostRequest;
use App\Http\Resources\Api\V1\FinancialCostResource;
use App\Models\FinancialCost;
use App\Services\Audit\ActivityLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FinancialCostController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ActivityLogService $activityLog,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = FinancialCost::query();

        if ($request->filled('category') && $request->string('category')->toString() !== 'all') {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('from')) {
            $query->whereDate('cost_date', '>=', $request->string('from')->toString());
        }

        if ($request->filled('to')) {
            $query->whereDate('cost_date', '<=', $request->string('to')->toString());
        }

        $costs = $query->orderByDesc('cost_date')->orderByDesc('id')->get();

        return $this->paginatedOrCollectionResponse(
            $costs,
            FinancialCostResource::class,
            'تم جلب سجل التكاليف والمصروفات بنجاح'
        );
    }

    public function store(StoreFinancialCostRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $costDate = $validated['cost_date'] ?? $validated['date'] ?? now()->format('Y-m-d');

        $cost = FinancialCost::query()->create([
            'code' => 'cost-'.Str::lower(Str::random(8)),
            'title' => trim((string) $validated['title']),
            'category' => (string) $validated['category'],
            'amount' => (float) $validated['amount'],
            'cost_date' => $costDate,
            'is_recurring' => (bool) ($validated['is_recurring'] ?? false),
            'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : '',
        ]);

        $this->activityLog->record(new ActivityLogDTO(
            entity: ActivityEntity::FINANCE,
            action: 'إضافة تكلفة',
            summary: sprintf('تم تسجيل مصروف "%s"', $cost->title),
            entityId: $cost->code,
            newValue: sprintf('%s ج.م', $cost->amount),
        ));

        return $this->resourceResponse(
            new FinancialCostResource($cost),
            'تمت إضافة التكلفة بنجاح',
            201
        );
    }

    public function update(UpdateFinancialCostRequest $request, string $identifier): JsonResponse
    {
        $cost = $this->findOrFail($identifier);
        $validated = $request->validated();
        $oldAmount = $cost->amount;

        $attributes = [];
        if (array_key_exists('title', $validated)) {
            $attributes['title'] = trim((string) $validated['title']);
        }
        if (array_key_exists('category', $validated)) {
            $attributes['category'] = (string) $validated['category'];
        }
        if (array_key_exists('amount', $validated)) {
            $attributes['amount'] = (float) $validated['amount'];
        }
        if (array_key_exists('cost_date', $validated) || array_key_exists('date', $validated)) {
            $attributes['cost_date'] = $validated['cost_date'] ?? $validated['date'] ?? $cost->cost_date;
        }
        if (array_key_exists('is_recurring', $validated)) {
            $attributes['is_recurring'] = (bool) $validated['is_recurring'];
        }
        if (array_key_exists('notes', $validated)) {
            $attributes['notes'] = trim((string) ($validated['notes'] ?? ''));
        }

        $cost->fill($attributes)->save();

        $this->activityLog->record(new ActivityLogDTO(
            entity: ActivityEntity::FINANCE,
            action: 'تعديل تكلفة',
            summary: sprintf('تم تحديث بند المصروف "%s"', $cost->title),
            entityId: $cost->code,
            oldValue: sprintf('%s ج.م', $oldAmount),
            newValue: sprintf('%s ج.م', $cost->amount),
        ));

        return $this->resourceResponse(
            new FinancialCostResource($cost->fresh()),
            'تم تحديث التكلفة بنجاح'
        );
    }

    public function destroy(string $identifier): JsonResponse
    {
        $cost = $this->findOrFail($identifier);
        $title = $cost->title;
        $code = $cost->code;
        $amount = $cost->amount;

        $cost->delete();

        $this->activityLog->record(new ActivityLogDTO(
            entity: ActivityEntity::FINANCE,
            action: 'حذف تكلفة',
            summary: sprintf('تم حذف بند المصروف "%s"', $title),
            entityId: $code,
            oldValue: sprintf('%s ج.م', $amount),
        ));

        return $this->successResponse(null, 'تم حذف التكلفة بنجاح');
    }

    private function findOrFail(string $identifier): FinancialCost
    {
        $cost = is_numeric($identifier)
            ? FinancialCost::query()->find((int) $identifier)
            : FinancialCost::query()->where('code', $identifier)->first();

        if (! $cost) {
            throw new ResourceNotFoundException('بند التكلفة المطلوب غير موجود');
        }

        return $cost;
    }
}
