<?php

declare(strict_types=1);

namespace App\Services\Supplier;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface SupplierServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Supplier;

    /**
     * @param  list<int|string>  $ids
     */
    public function findByIds(array $ids): Collection;

    public function create(Request $request): Supplier;

    public function update(int|string $id, Request $request): Supplier;

    public function delete(int|string $id, Request $request): bool;

    /**
     * @param  list<int|string>  $ids
     */
    public function bulkDelete(array $ids, Request $request): int;
}
