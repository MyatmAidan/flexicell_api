<?php

declare(strict_types=1);

namespace App\Services\Blog;

use App\Models\Blog;
use Illuminate\Http\Request;

interface BlogServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Blog;

    public function create(Request $request): Blog;

    public function update(int|string $id, Request $request): Blog;

    public function delete(int|string $id): bool;
}
