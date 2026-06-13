<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CannotDeleteHasRelationsException;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Brand\BulkDeleteBrandRequest;
use App\Http\Requests\Brand\CreateBrandRequest;
use App\Http\Requests\Brand\UpdateBrandRequest;
use App\Http\Resources\BrandResource;
use App\Services\Brand\BrandServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function __construct(
        private BrandServiceInterface $brandService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'brands.view');
        $paginator = $this->brandService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            BrandResource::class,
            'All brands retrieved.'
        );
    }

    public function store(CreateBrandRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'brands.create');
        $brand = $this->brandService->create($request);

        return ApiResponse::created(
            BrandResource::make($brand),
            'Brand created successfully'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'brands.view');
        $brand = $this->brandService->findById($id);

        if (! $brand) {
            return ApiResponse::notFound('Brand not found');
        }

        return ApiResponse::success(
            BrandResource::make($brand),
            'Brand retrieved successfully'
        );
    }

    public function update(UpdateBrandRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'brands.update');
        $brand = $this->brandService->update($id, $request);

        return ApiResponse::updated(
            BrandResource::make($brand),
            'Brand updated successfully'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'brands.delete');

        $brand = $this->brandService->findById($id);
        if (! $brand) {
            return ApiResponse::notFound('Brand not found');
        }

        try {
            $deleted = $this->brandService->delete($id, $request);
        } catch (CannotDeleteHasRelationsException $e) {
            return ApiResponse::conflict($e->getMessage());
        }

        if (! $deleted) {
            return ApiResponse::notFound('Brand not found');
        }

        return ApiResponse::deleted('Brand deleted successfully');
    }

    public function bulkDestroy(BulkDeleteBrandRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'brands.delete');

        try {
            $ids = $request->validated('ids');
            $deleted = $this->brandService->bulkDelete($ids, $request);

            return ApiResponse::success(
                null,
                $deleted === 1 ? 'Brand deleted successfully' : "{$deleted} brands deleted successfully"
            );
        } catch (CannotDeleteHasRelationsException $e) {
            return ApiResponse::conflict($e->getMessage());
        }
    }
}
