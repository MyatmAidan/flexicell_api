<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardServiceInterface $dashboardService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'dashboard.view');

        return ApiResponse::success(
            $this->dashboardService->getStats(),
            'Dashboard stats retrieved successfully.'
        );
    }
}
