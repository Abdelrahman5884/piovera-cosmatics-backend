<?php

namespace App\Services\Analytics;

use App\Domain\Enums\OrderStatus;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;

class DashboardStatsService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly ProductRepositoryInterface $products,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverview(int $lowStockThreshold = 10): array
    {
        $statusCounts = $this->orders->countByStatus();
        $confirmedCount = ($statusCounts[OrderStatus::APPROVED->value] ?? 0)
            + ($statusCounts[OrderStatus::SHIPPED->value] ?? 0)
            + ($statusCounts[OrderStatus::DELIVERED->value] ?? 0);

        return [
            'totalRevenue' => round($this->orders->sumConfirmedRevenue(), 2),
            'totalOrders' => array_sum($statusCounts),
            'confirmedCount' => $confirmedCount,
            'pendingCount' => $statusCounts[OrderStatus::PENDING->value] ?? 0,
            'approvedCount' => $statusCounts[OrderStatus::APPROVED->value] ?? 0,
            'shippedCount' => $statusCounts[OrderStatus::SHIPPED->value] ?? 0,
            'deliveredCount' => $statusCounts[OrderStatus::DELIVERED->value] ?? 0,
            'rejectedCount' => $statusCounts[OrderStatus::REJECTED->value] ?? 0,
            'topProducts' => $this->orders->getTopSellingItems(5),
            'paymentBreakdown' => $this->orders->getPaymentMethodBreakdown(),
            'recentPendingOrders' => $this->orders->getRecentPending(4),
            'lowStockProducts' => $this->products->getLowStock($lowStockThreshold),
        ];
    }
}
