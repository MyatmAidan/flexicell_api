<?php

declare(strict_types=1);

namespace App\Repositories\InstallmentRate;

use App\Models\InstallmentRate;
use App\Utility;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class InstallmentRateRepository implements InstallmentRateRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = InstallmentRate::query();
        $query = Utility::applySearch($request, $query, ['month_option']);
        $query = Utility::applySort($request, $query, ['month_option', 'rate', 'created_at'], 'created_at');
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?InstallmentRate
    {
        return InstallmentRate::find($id);
    }

    public function findByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return InstallmentRate::whereIn('id', $ids)->get();
    }

    public function create(array $data): InstallmentRate
    {
        return InstallmentRate::create($data);
    }

    public function update(InstallmentRate $installmentRate, array $data): InstallmentRate
    {
        $installmentRate->update($data);

        return $installmentRate->fresh();
    }

    public function delete(int|string $id): bool
    {
        $installmentRate = InstallmentRate::find($id);
        if (! $installmentRate) {
            return false;
        }

        return (bool) $installmentRate->delete();
    }

    public function bulkDelete(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        return InstallmentRate::whereIn('id', $ids)->delete();
    }
}
