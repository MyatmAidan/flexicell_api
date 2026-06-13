<?php

declare(strict_types=1);

namespace App\Repositories\Brand;

use App\Models\Brands;
use App\Utility;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class BrandRepository implements BrandRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = Brands::query()->withCount('products');
        $query = Utility::applySearch($request, $query, ['brand_name']);
        $query = Utility::applySort($request, $query, ['brand_name', 'created_at'], 'created_at');
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?Brands
    {
        return Brands::withCount('products')->find($id);
    }

    public function findByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return Brands::whereIn('id', $ids)->get();
    }

    public function create(array $data): Brands
    {
        return Brands::create($data);
    }

    public function update(Brands $brand, array $data): Brands
    {
        $brand->update($data);

        return $brand->fresh(['products']);
    }

    public function delete(int|string $id): bool
    {
        $brand = Brands::find($id);
        if (! $brand) {
            return false;
        }

        return (bool) $brand->delete();
    }

    public function bulkDelete(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        return Brands::whereIn('id', $ids)->delete();
    }
}
