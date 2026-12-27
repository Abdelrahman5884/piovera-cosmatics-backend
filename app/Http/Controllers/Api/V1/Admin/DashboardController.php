<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\OrderResource;
use App\Http\Resources\Api\V1\ProductResource;
use App\Services\Analytics\DashboardStatsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly DashboardStatsService $statsService,
    ) {
    }

    public function overview(Request $request): JsonResponse
    {
        $threshold = max(1, (int) $request->query('low_stock_threshold', 10));
        $overview = $this->statsService->getOverview($threshold);

        return $this->successResponse([
            'totalRevenue' => $overview['totalRevenue'],
            'totalOrders' => $overview['totalOrders'],
            'confirmedCount' => $overview['confirmedCount'],
            'pendingCount' => $overview['pendingCount'],
            'approvedCount' => $overview['approvedCount'],
            'shippedCount' => $overview['shippedCount'],
            'deliveredCount' => $overview['deliveredCount'],
            'rejectedCount' => $overview['rejectedCount'],
            'topProducts' => $overview['topProducts'],
            'paymentBreakdown' => $overview['paymentBreakdown'],
            'recentPendingOrders' => OrderResource::collection($overview['recentPendingOrders'])->resolve($request),
            'lowStockProducts' => ProductResource::collection($overview['lowStockProducts'])->resolve($request),
        ], 'تم جلب إحصائيات لوحة التحكم بنجاح');
    }
}
