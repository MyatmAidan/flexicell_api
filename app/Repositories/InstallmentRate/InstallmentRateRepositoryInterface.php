<?php

declare(strict_types=1);

namespace App\Repositories\InstallmentRate;

use App\Models\InstallmentRate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface InstallmentRateRepositoryInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?InstallmentRate;

    /**
     * @param  list<int|string>  $ids
     */
    public function findByIds(array $ids): Collection;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): InstallmentRate;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(InstallmentRate $installmentRate, array $data): InstallmentRate;

    public function delete(int|string $id): bool;

    /**
     * @param  list<int|string>  $ids
     */
    public function bulkDelete(array $ids): int;
}
