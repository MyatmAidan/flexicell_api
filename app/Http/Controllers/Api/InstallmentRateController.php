<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\InstallmentRate\BulkDeleteInstallmentRateRequest;
use App\Http\Requests\InstallmentRate\CreateInstallmentRateRequest;
use App\Http\Requests\InstallmentRate\UpdateInstallmentRateRequest;
use App\Http\Resources\InstallmentRateResource;
use App\Services\InstallmentRate\InstallmentRateServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InstallmentRateController extends Controller
{
    public function __construct(
        private InstallmentRateServiceInterface $installmentRateService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'installment_rate.manage');
        $paginator = $this->installmentRateService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            InstallmentRateResource::class,
            'All installment plans retrieved.'
        );
    }

    public function store(CreateInstallmentRateRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'installment_rate.manage');
        $installmentRate = $this->installmentRateService->create($request);

        return ApiResponse::created(
            InstallmentRateResource::make($installmentRate),
            'Installment plan created successfully'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'installment_rate.manage');
        $installmentRate = $this->installmentRateService->findById($id);

        if (! $installmentRate) {
            return ApiResponse::notFound('Installment plan not found');
        }

        return ApiResponse::success(
            InstallmentRateResource::make($installmentRate),
            'Installment plan retrieved successfully'
        );
    }

    public function update(UpdateInstallmentRateRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'installment_rate.manage');
        $installmentRate = $this->installmentRateService->update($id, $request);

        return ApiResponse::updated(
            InstallmentRateResource::make($installmentRate),
            'Installment plan updated successfully'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'installment_rate.manage');

        $installmentRate = $this->installmentRateService->findById($id);
        if (! $installmentRate) {
            return ApiResponse::notFound('Installment plan not found');
        }

        $deleted = $this->installmentRateService->delete($id, $request);

        if (! $deleted) {
            return ApiResponse::notFound('Installment plan not found');
        }

        return ApiResponse::deleted('Installment plan deleted successfully.');
    }

    public function bulkDestroy(BulkDeleteInstallmentRateRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'installment_rate.manage');

        $ids = $request->validated('ids');
        $deleted = $this->installmentRateService->bulkDelete($ids, $request);

        return ApiResponse::success(
            null,
            $deleted === 1 ? 'Installment plan deleted successfully.' : "{$deleted} installment plans deleted successfully."
        );
    }
}
