<?php

declare(strict_types=1);

namespace App\Repositories\Customer;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface CustomerRepositoryInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Customer;

    /**
     * @param  list<int|string>  $ids
     */
    public function findByIds(array $ids): Collection;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Customer;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Customer $customer, array $data): Customer;

    public function delete(int|string $id): bool;

    /**
     * @param  list<int|string>  $ids
     */
    public function bulkDelete(array $ids): int;
}
