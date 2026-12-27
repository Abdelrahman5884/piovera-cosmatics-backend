<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ActivityLogResource;
use App\Services\Audit\ActivityLogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ActivityLogService $activityLogService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['entity', 'search', 'per_page', 'limit']);
        $logs = $this->activityLogService->list($filters);

        return $this->paginatedOrCollectionResponse($logs, ActivityLogResource::class, 'تم جلب سجل النشاط بنجاح');
    }
}
