<?php

declare(strict_types=1);

namespace App\Services\Brand;

use App\Models\Brands;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface BrandServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Brands;

    /**
     * @param  list<int|string>  $ids
     */
    public function findByIds(array $ids): Collection;

    public function create(Request $request): Brands;

    public function update(int|string $id, Request $request): Brands;

    public function delete(int|string $id, Request $request): bool;

    /**
     * @param  list<int|string>  $ids
     */
    public function bulkDelete(array $ids, Request $request): int;
}
