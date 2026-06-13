<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\Telegram\TelegramServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramController extends Controller
{
    public function __construct(
        private TelegramServiceInterface $telegramService
    ) {}

    public function status(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'dashboard.view');

        return ApiResponse::success([
            'configured' => $this->telegramService->isConfigured(),
        ], 'Telegram status retrieved.');
    }

    public function sendDailySales(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'dashboard.view');
        $result = $this->telegramService->runDailySalesSummary();

        return $result['ok']
            ? ApiResponse::success(null, $result['message'])
            : ApiResponse::badRequest($result['message']);
    }

    public function sendDailyStock(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'dashboard.view');
        $result = $this->telegramService->runDailyStockReport();

        return $result['ok']
            ? ApiResponse::success(null, $result['message'])
            : ApiResponse::badRequest($result['message']);
    }
}
