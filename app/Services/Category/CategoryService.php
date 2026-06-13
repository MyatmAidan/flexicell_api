<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Models\Category;
use App\Repositories\Category\CategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryService implements CategoryServiceInterface
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository
    ) {}

    public function getAll(Request $request)
    {
        return $this->categoryRepository->getAll($request);
    }

    public function findById(int|string $id): ?Category
    {
        return $this->categoryRepository->findById($id);
    }

    public function findByIds(array $ids): Collection
    {
        return $this->categoryRepository->findByIds($ids);
    }

    public function create(Request $request): Category
    {
        $data = $request->validated();

        DB::beginTransaction();
        try {
            $category = $this->categoryRepository->create($data);
            DB::commit();

            return $category->loadCount('products');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function update(int|string $id, Request $request): Category
    {
        $category = $this->categoryRepository->findById($id);
        if (! $category) {
            throw new ModelNotFoundException('Category not found');
        }

        $data = $request->validated();

        DB::beginTransaction();
        try {
            $category = $this->categoryRepository->update($category, $data);
            DB::commit();

            return $category->loadCount('products');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function delete(int|string $id, Request $request): bool
    {
        $category = $this->categoryRepository->findById($id);
        if (! $category) {
            return false;
        }

        return $this->categoryRepository->delete($id);
    }

    public function bulkDelete(array $ids, Request $request): int
    {
        return $this->categoryRepository->bulkDelete($ids);
    }
}
