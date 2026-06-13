<?php

declare(strict_types=1);

namespace App\Repositories\Supplier;

use App\Models\Supplier;
use App\Utility;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class SupplierRepository implements SupplierRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = Supplier::query()->withCount('purchases');
        $query = Utility::applySearch($request, $query, ['company_name', 'phone', 'address']);
        $query = Utility::applySort($request, $query, ['company_name', 'debt_total', 'created_at'], 'created_at');
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?Supplier
    {
        return Supplier::withCount('purchases')
            ->with([
                'purchases' => fn ($q) => $q->latest('purchase_at')->limit(20),
            ])
            ->find($id);
    }

    public function findByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return Supplier::whereIn('id', $ids)->get();
    }

    public function create(array $data): Supplier
    {
        return Supplier::create($data);
    }

    public function update(Supplier $supplier, array $data): Supplier
    {
        $supplier->update($data);

        return $supplier->fresh();
    }

    public function delete(int|string $id): bool
    {
        $supplier = Supplier::find($id);
        if (! $supplier) {
            return false;
        }

        return (bool) $supplier->delete();
    }

    public function bulkDelete(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        return Supplier::whereIn('id', $ids)->delete();
    }
}
