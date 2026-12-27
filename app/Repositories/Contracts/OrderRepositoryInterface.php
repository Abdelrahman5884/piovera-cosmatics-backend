<?php

namespace App\Repositories\Contracts;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * @extends BaseRepositoryInterface<Order>
 */
interface OrderRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * @param array<string, mixed> $filters
     * @return Collection<int, Order>|LengthAwarePaginator<int, Order>
     */
    public function filter(array $filters): Collection|LengthAwarePaginator;

    /**
     * @param list<string> $orderCodes
     * @param list<string> $phones
     * @return Collection<int, Order>
     */
    public function track(?string $query = null, ?string $status = null, array $orderCodes = [], array $phones = []): Collection;

    public function findByIdentifier(int|string $identifier): ?Order;

    public function findByIdentifierForUpdate(int|string $identifier): ?Order;

    public function generateNextOrderCode(): string;

    /**
     * @return Collection<int, Order>
     */
    public function getConfirmedOrders(): Collection;

    /**
     * @return Collection<int, Order>
     */
    public function getRecentPending(int $limit = 4): Collection;

    /**
     * @return array<string, int>
     */
    public function countByStatus(): array;

    public function sumConfirmedRevenue(): float;

    /**
     * @return array<int, array{id: string, name: string, image: ?string, units: int, revenue: float}>
     */
    public function getTopSellingItems(int $limit = 5): array;

    /**
     * @return array<string, array{count: int, total: float}>
     */
    public function getPaymentMethodBreakdown(): array;
}
