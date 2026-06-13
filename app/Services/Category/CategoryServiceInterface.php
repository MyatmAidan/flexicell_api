<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface CategoryServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Category;

    /**
     * @param  list<int|string>  $ids
     */
    public function findByIds(array $ids): Collection;

    public function create(Request $request): Category;

    public function update(int|string $id, Request $request): Category;

    public function delete(int|string $id, Request $request): bool;

    /**
     * @param  list<int|string>  $ids
     */
    public function bulkDelete(array $ids, Request $request): int;
}
