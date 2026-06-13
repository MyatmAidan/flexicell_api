<?php

declare(strict_types=1);

namespace App\Repositories\Supplier;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface SupplierRepositoryInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Supplier;

    /**
     * @param  list<int|string>  $ids
     */
    public function findByIds(array $ids): Collection;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Supplier;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Supplier $supplier, array $data): Supplier;

    public function delete(int|string $id): bool;

    /**
     * @param  list<int|string>  $ids
     */
    public function bulkDelete(array $ids): int;
}
