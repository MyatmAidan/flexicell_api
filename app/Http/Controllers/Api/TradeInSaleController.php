<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\TradeInSale\CheckoutRequest;
use App\Services\TradeInSale\TradeInSaleServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TradeInSaleController extends Controller
{
    public function __construct(
        private TradeInSaleServiceInterface $tradeInSaleService
    ) {}

    public function bootstrap(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'direct_sale.manage');

        return ApiResponse::success(
            $this->tradeInSaleService->bootstrap(),
            'Trade-in sale bootstrap data retrieved.'
        );
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'direct_sale.manage');

        return ApiResponse::success(
            $this->tradeInSaleService->searchCustomers($request->input('q', '')),
            'Customers retrieved successfully.'
        );
    }

    public function checkout(CheckoutRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'direct_sale.manage');

        try {
            $result = $this->tradeInSaleService->checkout(
                $request->validated(),
                $request->user()->id,
                $request
            );
        } catch (ValidationException $e) {
            return ApiResponse::validationError(
                $e->errors(),
                collect($e->errors())->flatten()->first() ?? 'Checkout validation failed.'
            );
        }

        return ApiResponse::created($result, 'Trade-in checkout completed successfully.');
    }
}
