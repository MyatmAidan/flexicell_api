<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierPurchase\CreateSupplierPurchaseRequest;
use App\Http\Requests\SupplierPurchase\ReceiveSupplierPurchaseRequest;
use App\Http\Resources\ProductVariantSearchResource;
use App\Http\Resources\SupplierPurchaseResource;
use App\Models\SupplierPurchaseItem;
use App\Services\SupplierPurchase\SupplierPurchaseServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SupplierPurchaseController extends Controller
{
    public function __construct(
        private SupplierPurchaseServiceInterface $supplierPurchaseService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'supplier.manage');
        $paginator = $this->supplierPurchaseService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            SupplierPurchaseResource::class,
            'Supplier purchases retrieved successfully.'
        );
    }

    public function store(CreateSupplierPurchaseRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'supplier.manage');

        try {
            $purchase = $this->supplierPurchaseService->create(
                $request->validated(),
                (string) $request->user()->id
            );
        } catch (ValidationException $e) {
            return ApiResponse::validationError($e->errors(), collect($e->errors())->flatten()->first() ?? 'Validation failed.');
        }

        return ApiResponse::created(
            SupplierPurchaseResource::make($purchase),
            'Purchase order created. Receive stock with IMEIs on the purchase detail page.'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'supplier.manage');
        $purchase = $this->supplierPurchaseService->findById($id);

        if (! $purchase) {
            return ApiResponse::notFound('Supplier purchase not found');
        }

        return ApiResponse::success(
            SupplierPurchaseResource::make($purchase),
            'Supplier purchase retrieved successfully'
        );
    }

    public function receive(ReceiveSupplierPurchaseRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'supplier.manage');
        $purchase = $this->supplierPurchaseService->findById($id);

        if (! $purchase) {
            return ApiResponse::notFound('Supplier purchase not found');
        }

        $devicesByItem = [];
        foreach ($request->validated('lines') as $line) {
            $itemId = (int) $line['item_id'];
            if (! SupplierPurchaseItem::where('id', $itemId)->where('purchase_id', $purchase->id)->exists()) {
                return ApiResponse::validationError(['lines' => ['Invalid purchase line.']], 'Invalid purchase line.');
            }
            $devicesByItem[$itemId] = $line['devices'];
        }

        try {
            $purchase = $this->supplierPurchaseService->receive($purchase, $devicesByItem);
        } catch (ValidationException $e) {
            return ApiResponse::validationError(
                $e->errors(),
                collect($e->errors())->flatten()->first() ?? 'Validation failed.'
            );
        }

        return ApiResponse::success(
            SupplierPurchaseResource::make($purchase),
            'Stock received and devices added to inventory.'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'supplier.manage');
        $purchase = $this->supplierPurchaseService->findById($id);

        if (! $purchase) {
            return ApiResponse::notFound('Supplier purchase not found');
        }

        try {
            $this->supplierPurchaseService->delete($purchase);
        } catch (ValidationException $e) {
            return ApiResponse::validationError(
                $e->errors(),
                collect($e->errors())->flatten()->first() ?? 'Cannot delete purchase.'
            );
        }

        return ApiResponse::deleted('Purchase deleted successfully');
    }

    public function searchVariants(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'supplier.manage');
        $variants = $this->supplierPurchaseService->searchVariants($request);

        return ApiResponse::success(
            ProductVariantSearchResource::collection($variants),
            'Product variants retrieved successfully'
        );
    }
}
