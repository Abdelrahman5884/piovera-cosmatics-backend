<?php

namespace App\Repositories\Eloquent;

use App\Domain\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * @extends BaseRepository<Order>
 */
class EloquentOrderRepository extends BaseRepository implements OrderRepositoryInterface
{
    public function __construct(Order $model)
    {
        parent::__construct($model);
    }

    public function filter(array $filters): Collection|LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with('items')->latest('created_at')->latest('id');

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['payment_method']) && $filters['payment_method'] !== 'all') {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (! empty($filters['governorate']) && $filters['governorate'] !== 'all') {
            $query->where('governorate', $filters['governorate']);
        }

        if (! empty($filters['date'])) {
            $query->whereDate('created_at', $filters['date']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $this->applySearchClause($query, (string) $filters['search'], includeSender: true);
        }

        if (! empty($filters['per_page'])) {
            return $query->paginate(min(100, max(1, (int) $filters['per_page'])));
        }

        return $query->get();
    }

    public function track(?string $query = null, ?string $status = null, array $orderCodes = [], array $phones = []): Collection
    {
        $cleanQuery = $query !== null ? trim($query) : '';
        $normalizedCodes = array_values(array_unique(array_filter(array_map(
            static fn (string $c): string => strtoupper(trim($c)),
            array_slice($orderCodes, 0, 50)
        ))));
        $normalizedPhones = array_values(array_unique(array_filter(array_map(
            fn (string $p): string => $this->normalizePhoneForExactMatch($p),
            array_slice($phones, 0, 10)
        ))));

        // Never expose all customers' orders when no identifier is provided
        if ($cleanQuery === '' && $normalizedCodes === [] && $normalizedPhones === []) {
            return new Collection();
        }

        $relations = ['items'];
        if ($this->hasReviewOrderLink()) {
            $relations[] = 'review';
        }

        $builder = $this->model->newQuery()->with($relations)->latest('created_at')->latest('id');

        if (! empty($status) && $status !== 'all') {
            $builder->where('status', $status);
        }

        if ($cleanQuery !== '') {
            $upperCode = strtoupper($cleanQuery);
            if (preg_match('/^(?:INV-)?(PV-\d+)(?:[\-\|:\/][A-Z0-9]+)?$/', $upperCode, $codeMatch) === 1) {
                $upperCode = $codeMatch[1];
            }
            $exactPhone = $this->normalizePhoneForExactMatch($cleanQuery);

            $builder->where(function (Builder $q) use ($upperCode, $exactPhone): void {
                $q->whereRaw('UPPER(order_code) = ?', [$upperCode]);

                if ($exactPhone !== '') {
                    $q->orWhere('customer_phone', $exactPhone)
                        ->orWhere('customer_backup_phone', $exactPhone);
                }
            });
        } else {
            $builder->where(function (Builder $q) use ($normalizedCodes, $normalizedPhones): void {
                if ($normalizedCodes !== []) {
                    $placeholders = implode(', ', array_fill(0, count($normalizedCodes), '?'));
                    $q->whereRaw("UPPER(order_code) IN ({$placeholders})", $normalizedCodes);
                }

                if ($normalizedPhones !== []) {
                    $method = $normalizedCodes !== [] ? 'orWhereIn' : 'whereIn';
                    $q->{$method}('customer_phone', $normalizedPhones)
                        ->orWhereIn('customer_backup_phone', $normalizedPhones);
                }
            });
        }

        return $builder->get();
    }

    private function hasReviewOrderLink(): bool
    {
        static $cached = null;
        if ($cached === null || app()->runningUnitTests()) {
            try {
                $cached = Schema::hasColumn('reviews', 'order_id');
            } catch (\Throwable) {
                $cached = false;
            }
        }

        return $cached;
    }

    private function normalizePhoneForExactMatch(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '20') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }

        return strlen($digits) >= 10 ? $digits : '';
    }

    public function findByIdentifier(int|string $identifier): ?Order
    {
        return $this->applyIdentifierQuery($this->model->newQuery()->with('items'), $identifier)->first();
    }

    public function findByIdentifierForUpdate(int|string $identifier): ?Order
    {
        return $this->applyIdentifierQuery($this->model->newQuery()->with('items')->lockForUpdate(), $identifier)->first();
    }

    public function generateNextOrderCode(): string
    {
        $codes = $this->model->newQuery()
            ->lockForUpdate()
            ->pluck('order_code');

        $maxNumber = 1000;
        foreach ($codes as $code) {
            if (preg_match('/^PV-(\d+)$/i', (string) $code, $matches) === 1) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        return 'PV-'.($maxNumber + 1);
    }

    public function getConfirmedOrders(): Collection
    {
        return $this->model->newQuery()
            ->with('items')
            ->whereIn('status', [
                OrderStatus::APPROVED->value,
                OrderStatus::SHIPPED->value,
                OrderStatus::DELIVERED->value,
            ])
            ->latest('created_at')
            ->get();
    }

    public function getRecentPending(int $limit = 4): Collection
    {
        return $this->model->newQuery()
            ->with('items')
            ->where('status', OrderStatus::PENDING->value)
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    public function countByStatus(): array
    {
        $rows = $this->model->newQuery()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $counts = [];
        foreach (OrderStatus::cases() as $status) {
            $counts[$status->value] = (int) ($rows[$status->value] ?? 0);
        }

        return $counts;
    }

    public function sumConfirmedRevenue(): float
    {
        return (float) $this->model->newQuery()
            ->whereIn('status', [
                OrderStatus::APPROVED->value,
                OrderStatus::SHIPPED->value,
                OrderStatus::DELIVERED->value,
            ])
            ->sum('total');
    }

    public function getTopSellingItems(int $limit = 5): array
    {
        $confirmedStatuses = [
            OrderStatus::APPROVED->value,
            OrderStatus::SHIPPED->value,
            OrderStatus::DELIVERED->value,
        ];

        $items = OrderItem::query()
            ->whereHas('order', fn (Builder $query) => $query->whereIn('status', $confirmedStatuses))
            ->get();

        $grouped = [];
        foreach ($items as $item) {
            $key = $item->item_code ?: ($item->is_bundle ? 'bundle-'.$item->bundle_id : 'prod-'.$item->product_id);
            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'id' => (string) $key,
                    'name' => $item->name,
                    'image' => $item->image,
                    'units' => 0,
                    'revenue' => 0.0,
                ];
            }
            $grouped[$key]['units'] += (int) $item->quantity;
            $grouped[$key]['revenue'] += (float) $item->line_total;
        }

        usort($grouped, static fn (array $a, array $b): int => $b['revenue'] <=> $a['revenue']);

        return array_slice(array_values($grouped), 0, $limit);
    }

    public function getPaymentMethodBreakdown(): array
    {
        $rows = $this->model->newQuery()
            ->selectRaw('payment_method, COUNT(*) as orders_count, SUM(total) as total_amount')
            ->whereIn('status', [
                OrderStatus::APPROVED->value,
                OrderStatus::SHIPPED->value,
                OrderStatus::DELIVERED->value,
            ])
            ->groupBy('payment_method')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $method = $row->payment_method instanceof \BackedEnum
                ? $row->payment_method->value
                : (string) $row->payment_method;

            $result[$method] = [
                'count' => (int) $row->orders_count,
                'total' => round((float) $row->total_amount, 2),
            ];
        }

        return $result;
    }

    private function applyIdentifierQuery(Builder $query, int|string $identifier): Builder
    {
        if (is_int($identifier) || ctype_digit((string) $identifier)) {
            return $query->where('id', (int) $identifier);
        }

        return $query->whereRaw('UPPER(order_code) = ?', [strtoupper(trim($identifier))]);
    }

    private function applySearchClause(Builder $query, string $rawQuery, bool $includeSender): void
    {
        $clean = trim($rawQuery);
        $like = '%'.$clean.'%';
        $digitsOnly = preg_replace('/\D+/', '', $clean) ?? '';
        $likeOp = $this->model->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query->where(function (Builder $builder) use ($like, $digitsOnly, $includeSender, $likeOp): void {
            $builder->where('order_code', $likeOp, $like)
                ->orWhere('customer_name', $likeOp, $like)
                ->orWhere('governorate', $likeOp, $like)
                ->orWhere('city', $likeOp, $like);

            if ($includeSender) {
                $builder->orWhere('payment_sender_identifier', $likeOp, $like);
            }

            if (strlen($digitsOnly) >= 3) {
                $phoneLike = '%'.$digitsOnly.'%';
                $builder->orWhere('customer_phone', $likeOp, $phoneLike)
                    ->orWhere('customer_backup_phone', $likeOp, $phoneLike);
            }
        });
    }
}
