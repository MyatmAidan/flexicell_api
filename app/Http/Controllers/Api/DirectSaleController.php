<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\DirectSale\CheckoutRequest;
use App\Models\Product;
use App\Services\DirectSale\DirectSaleServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DirectSaleController extends Controller
{
    public function __construct(
        private DirectSaleServiceInterface $directSaleService
    ) {}

    public function bootstrap(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'direct_sale.manage');

        return ApiResponse::success(
            $this->directSaleService->bootstrap(),
            'Direct sale bootstrap data retrieved.'
        );
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'direct_sale.manage');

        return ApiResponse::success(
            $this->directSaleService->searchProducts($request->input('q')),
            'Products retrieved successfully.'
        );
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'direct_sale.manage');

        return ApiResponse::success(
            $this->directSaleService->searchCustomers($request->input('q', '')),
            'Customers retrieved successfully.'
        );
    }

    public function searchDevices(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'direct_sale.manage');

        $result = $this->directSaleService->searchDevices($request->input('imei'));

        if (! $result['available']) {
            return ApiResponse::validationError(
                ['imei' => [$result['message'] ?? 'Device is not available for sale.']],
                $result['message'] ?? 'Device is not available for sale.'
            );
        }

        return ApiResponse::success(
            $result['data'],
            'Device lookup completed.'
        );
    }

    public function checkVariantStock(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'direct_sale.manage');

        return ApiResponse::success(
            $this->directSaleService->checkVariantStock($request->all()),
            'Variant stock checked.'
        );
    }

    public function variants(Request $request, Product $product): JsonResponse
    {
        $this->requirePermission($request, 'direct_sale.manage');

        return ApiResponse::success(
            $this->directSaleService->variants($product),
            'Product variants retrieved.'
        );
    }

    public function checkout(CheckoutRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'direct_sale.manage');

        try {
            $attachments = $request->hasFile('attachments')
                ? $request->file('attachments')
                : null;

            $result = $this->directSaleService->checkout(
                $request->validated(),
                $request->user()->id,
                $attachments
            );
        } catch (ValidationException $e) {
            return ApiResponse::validationError(
                $e->errors(),
                collect($e->errors())->flatten()->first() ?? 'Checkout validation failed.'
            );
        }

        return ApiResponse::created($result, 'Checkout completed successfully.');
    }
}
