<?php

declare(strict_types=1);

namespace App\Services\Customer;

use App\Exceptions\CannotDeleteHasRelationsException;
use App\Models\Customer;
use App\Repositories\Customer\CustomerRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerService implements CustomerServiceInterface
{
    public function __construct(
        private CustomerRepositoryInterface $customerRepository
    ) {}

    public function getAll(Request $request)
    {
        return $this->customerRepository->getAll($request);
    }

    public function findById(int|string $id): ?Customer
    {
        return $this->customerRepository->findById($id);
    }

    public function findByIds(array $ids): Collection
    {
        return $this->customerRepository->findByIds($ids);
    }

    public function create(Request $request): Customer
    {
        $data = $request->validated();

        DB::beginTransaction();
        try {
            $customer = $this->customerRepository->create($data);
            DB::commit();

            return $customer->load('user:id,name,email')->loadCount('orders');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function update(int|string $id, Request $request): Customer
    {
        $customer = $this->customerRepository->findById($id);
        if (! $customer) {
            throw new ModelNotFoundException('Customer not found');
        }

        $data = $request->validated();

        DB::beginTransaction();
        try {
            $customer = $this->customerRepository->update($customer, $data);
            DB::commit();

            return $customer->loadCount('orders');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function delete(int|string $id, Request $request): bool
    {
        $customer = $this->customerRepository->findById($id);
        if (! $customer) {
            return false;
        }

        if ($customer->orders()->exists()) {
            throw new CannotDeleteHasRelationsException(
                'Cannot delete a customer with existing orders.'
            );
        }

        return $this->customerRepository->delete($id);
    }

    public function bulkDelete(array $ids, Request $request): int
    {
        $customers = $this->customerRepository->findByIds($ids);

        $withOrders = [];
        foreach ($customers as $customer) {
            if ($customer->orders()->exists()) {
                $withOrders[] = $customer->name;
            }
        }

        if ($withOrders !== []) {
            $names = implode(', ', array_slice($withOrders, 0, 5));
            if (count($withOrders) > 5) {
                $names .= ' and ' . (count($withOrders) - 5) . ' more';
            }

            throw new CannotDeleteHasRelationsException(
                'Cannot delete: the following customers have orders: ' . $names
            );
        }

        return $this->customerRepository->bulkDelete($ids);
    }
}
