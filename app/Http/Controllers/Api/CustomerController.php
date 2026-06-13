<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CannotDeleteHasRelationsException;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\BulkDeleteCustomerRequest;
use App\Http\Requests\Customer\CreateCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Services\Customer\CustomerServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(
        private CustomerServiceInterface $customerService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'customers.view');
        $paginator = $this->customerService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            CustomerResource::class,
            'All customers retrieved.'
        );
    }

    public function store(CreateCustomerRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'customers.create');
        $customer = $this->customerService->create($request);

        return ApiResponse::created(
            CustomerResource::make($customer),
            'Customer created successfully.'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'customers.view');
        $customer = $this->customerService->findById($id);

        if (! $customer) {
            return ApiResponse::notFound('Customer not found');
        }

        return ApiResponse::success(
            CustomerResource::make($customer),
            'Customer retrieved successfully'
        );
    }

    public function update(UpdateCustomerRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'customers.update');
        $customer = $this->customerService->update($id, $request);

        return ApiResponse::updated(
            CustomerResource::make($customer),
            'Customer updated successfully.'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'customers.delete');

        $customer = $this->customerService->findById($id);
        if (! $customer) {
            return ApiResponse::notFound('Customer not found');
        }

        try {
            $deleted = $this->customerService->delete($id, $request);
        } catch (CannotDeleteHasRelationsException $e) {
            return ApiResponse::conflict($e->getMessage());
        }

        if (! $deleted) {
            return ApiResponse::notFound('Customer not found');
        }

        return ApiResponse::deleted('Customer deleted successfully.');
    }

    public function bulkDestroy(BulkDeleteCustomerRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'customers.delete');

        try {
            $ids = $request->validated('ids');
            $deleted = $this->customerService->bulkDelete($ids, $request);

            return ApiResponse::success(
                null,
                $deleted === 1 ? 'Customer deleted successfully.' : "{$deleted} customers deleted successfully."
            );
        } catch (CannotDeleteHasRelationsException $e) {
            return ApiResponse::conflict($e->getMessage());
        }
    }
}
