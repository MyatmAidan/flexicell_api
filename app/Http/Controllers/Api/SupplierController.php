<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CannotDeleteHasRelationsException;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\BulkDeleteSupplierRequest;
use App\Http\Requests\Supplier\CreateSupplierRequest;
use App\Http\Requests\Supplier\UpdateSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Services\Supplier\SupplierServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function __construct(
        private SupplierServiceInterface $supplierService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'suppliers.view');
        $paginator = $this->supplierService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            SupplierResource::class,
            'All suppliers retrieved.'
        );
    }

    public function store(CreateSupplierRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'suppliers.create');
        $supplier = $this->supplierService->create($request);

        return ApiResponse::created(
            SupplierResource::make($supplier),
            'Supplier created successfully.'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'suppliers.view');
        $supplier = $this->supplierService->findById($id);

        if (! $supplier) {
            return ApiResponse::notFound('Supplier not found');
        }

        return ApiResponse::success(
            SupplierResource::make($supplier),
            'Supplier retrieved successfully'
        );
    }

    public function update(UpdateSupplierRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'suppliers.update');
        $supplier = $this->supplierService->update($id, $request);

        return ApiResponse::updated(
            SupplierResource::make($supplier),
            'Supplier updated successfully.'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'suppliers.delete');

        $supplier = $this->supplierService->findById($id);
        if (! $supplier) {
            return ApiResponse::notFound('Supplier not found');
        }

        try {
            $deleted = $this->supplierService->delete($id, $request);
        } catch (CannotDeleteHasRelationsException $e) {
            return ApiResponse::conflict($e->getMessage());
        }

        if (! $deleted) {
            return ApiResponse::notFound('Supplier not found');
        }

        return ApiResponse::deleted('Supplier deleted successfully.');
    }

    public function bulkDestroy(BulkDeleteSupplierRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'suppliers.delete');

        try {
            $ids = $request->validated('ids');
            $deleted = $this->supplierService->bulkDelete($ids, $request);

            return ApiResponse::success(
                null,
                $deleted === 1 ? 'Supplier deleted successfully.' : "{$deleted} suppliers deleted successfully."
            );
        } catch (CannotDeleteHasRelationsException $e) {
            return ApiResponse::conflict($e->getMessage());
        }
    }
}
