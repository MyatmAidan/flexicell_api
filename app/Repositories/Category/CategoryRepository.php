<?php

declare(strict_types=1);

namespace App\Repositories\Category;

use App\Models\Category;
use App\Utility;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class CategoryRepository implements CategoryRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = Category::query()->withCount('products');
        $query = Utility::applySearch($request, $query, ['category_name']);
        $query = Utility::applySort($request, $query, ['category_name', 'created_at'], 'created_at');
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?Category
    {
        return Category::withCount('products')->find($id);
    }

    public function findByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return Category::whereIn('id', $ids)->get();
    }

    public function create(array $data): Category
    {
        return Category::create($data);
    }

    public function update(Category $category, array $data): Category
    {
        $category->update($data);

        return $category->fresh();
    }

    public function delete(int|string $id): bool
    {
        $category = Category::find($id);
        if (! $category) {
            return false;
        }

        return (bool) $category->delete();
    }

    public function bulkDelete(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        return Category::whereIn('id', $ids)->delete();
    }
}
