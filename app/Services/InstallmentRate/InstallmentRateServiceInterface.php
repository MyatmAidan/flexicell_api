<?php

declare(strict_types=1);

namespace App\Services\InstallmentRate;

use App\Models\InstallmentRate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface InstallmentRateServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?InstallmentRate;

    /**
     * @param  list<int|string>  $ids
     */
    public function findByIds(array $ids): Collection;

    public function create(Request $request): InstallmentRate;

    public function update(int|string $id, Request $request): InstallmentRate;

    public function delete(int|string $id, Request $request): bool;

    /**
     * @param  list<int|string>  $ids
     */
    public function bulkDelete(array $ids, Request $request): int;
}
