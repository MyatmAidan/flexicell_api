<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Services\Order\OrderServiceInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private OrderServiceInterface $orderService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'orders.view');
        $paginator = $this->orderService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            OrderResource::class,
            'Orders retrieved successfully.'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'orders.view');
        $order = $this->orderService->findById($id);

        if (! $order) {
            return ApiResponse::notFound('Order not found');
        }

        return ApiResponse::success(
            OrderResource::make($order),
            'Order retrieved successfully.'
        );
    }

    public function receipt(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'orders.view');

        try {
            $receipt = $this->orderService->getReceiptData($id);
        } catch (ModelNotFoundException) {
            return ApiResponse::notFound('Order not found');
        }

        return ApiResponse::success(
            $receipt,
            'Order receipt retrieved successfully.'
        );
    }
}
