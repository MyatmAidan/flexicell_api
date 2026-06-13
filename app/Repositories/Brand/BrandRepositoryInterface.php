<?php

declare(strict_types=1);

namespace App\Repositories\Brand;

use App\Models\Brands;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface BrandRepositoryInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Brands;

    /**
     * @param  list<int|string>  $ids
     */
    public function findByIds(array $ids): Collection;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Brands;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Brands $brand, array $data): Brands;

    public function delete(int|string $id): bool;

    /**
     * @param  list<int|string>  $ids
     */
    public function bulkDelete(array $ids): int;
}
