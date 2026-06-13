<?php

declare(strict_types=1);

namespace App\Repositories\Blog;

use App\Models\Blog;
use Illuminate\Http\Request;

interface BlogRepositoryInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Blog;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Blog;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Blog $blog, array $data): Blog;

    public function delete(int|string $id): bool;
}
