<?php

declare(strict_types=1);

namespace App\Services\Customer;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface CustomerServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Customer;

    /**
     * @param  list<int|string>  $ids
     */
    public function findByIds(array $ids): Collection;

    public function create(Request $request): Customer;

    public function update(int|string $id, Request $request): Customer;

    public function delete(int|string $id, Request $request): bool;

    /**
     * @param  list<int|string>  $ids
     */
    public function bulkDelete(array $ids, Request $request): int;
}
