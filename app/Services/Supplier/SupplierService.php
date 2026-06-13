<?php

declare(strict_types=1);

namespace App\Services\Supplier;

use App\Exceptions\CannotDeleteHasRelationsException;
use App\Models\Supplier;
use App\Repositories\Supplier\SupplierRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierService implements SupplierServiceInterface
{
    public function __construct(
        private SupplierRepositoryInterface $supplierRepository
    ) {}

    public function getAll(Request $request)
    {
        return $this->supplierRepository->getAll($request);
    }

    public function findById(int|string $id): ?Supplier
    {
        return $this->supplierRepository->findById($id);
    }

    public function findByIds(array $ids): Collection
    {
        return $this->supplierRepository->findByIds($ids);
    }

    public function create(Request $request): Supplier
    {
        $data = [
            ...$request->validated(),
            'debt_total' => 0,
        ];

        DB::beginTransaction();
        try {
            $supplier = $this->supplierRepository->create($data);
            DB::commit();

            return $supplier->loadCount('purchases');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function update(int|string $id, Request $request): Supplier
    {
        $supplier = $this->supplierRepository->findById($id);
        if (! $supplier) {
            throw new ModelNotFoundException('Supplier not found');
        }

        $data = $request->validated();

        DB::beginTransaction();
        try {
            $supplier = $this->supplierRepository->update($supplier, $data);
            DB::commit();

            return $supplier->loadCount('purchases');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function delete(int|string $id, Request $request): bool
    {
        $supplier = $this->supplierRepository->findById($id);
        if (! $supplier) {
            return false;
        }

        if ($supplier->purchases()->exists()) {
            throw new CannotDeleteHasRelationsException(
                'Cannot delete a supplier with existing purchases.'
            );
        }

        return $this->supplierRepository->delete($id);
    }

    public function bulkDelete(array $ids, Request $request): int
    {
        $suppliers = $this->supplierRepository->findByIds($ids);

        $withPurchases = [];
        foreach ($suppliers as $supplier) {
            if ($supplier->purchases()->exists()) {
                $withPurchases[] = $supplier->company_name;
            }
        }

        if ($withPurchases !== []) {
            $names = implode(', ', array_slice($withPurchases, 0, 5));
            if (count($withPurchases) > 5) {
                $names .= ' and ' . (count($withPurchases) - 5) . ' more';
            }

            throw new CannotDeleteHasRelationsException(
                'Cannot delete: the following suppliers have purchases: ' . $names
            );
        }

        return $this->supplierRepository->bulkDelete($ids);
    }
}
