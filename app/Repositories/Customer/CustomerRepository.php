<?php

declare(strict_types=1);

namespace App\Repositories\Customer;

use App\Models\Customer;
use App\Utility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class CustomerRepository implements CustomerRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = Customer::query()
            ->with('user:id,name,email')
            ->withCount('orders');

        $query = $this->applyAccountTypeFilter($request, $query);
        $query = Utility::applySearch($request, $query, ['name', 'phone', 'email', 'address']);
        $query = Utility::applySort($request, $query, ['name', 'points', 'created_at'], 'created_at');
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?Customer
    {
        return Customer::with('user:id,name,email,phone')
            ->withCount('orders')
            ->with([
                'orders' => fn ($q) => $q->with('user:id,name')->latest()->limit(20),
            ])
            ->find($id);
    }

    public function findByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return Customer::whereIn('id', $ids)->get();
    }

    public function create(array $data): Customer
    {
        return Customer::create($data);
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);

        return $customer->fresh(['user:id,name,email']);
    }

    public function delete(int|string $id): bool
    {
        $customer = Customer::find($id);
        if (! $customer) {
            return false;
        }

        return (bool) $customer->delete();
    }

    public function bulkDelete(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        return Customer::whereIn('id', $ids)->delete();
    }

    private function applyAccountTypeFilter(Request $request, Builder $query): Builder
    {
        if (! $request->filled('account_type')) {
            return $query;
        }

        return match ($request->input('account_type')) {
            'registered' => $query->whereNotNull('user_id'),
            'walk-in' => $query->whereNull('user_id'),
            default => $query,
        };
    }
}
