<?php

declare(strict_types=1);

namespace App\Repositories\Category;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface CategoryRepositoryInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Category;

    /**
     * @param  list<int|string>  $ids
     */
    public function findByIds(array $ids): Collection;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Category;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data): Category;

    public function delete(int|string $id): bool;

    /**
     * @param  list<int|string>  $ids
     */
    public function bulkDelete(array $ids): int;
}
