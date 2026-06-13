<?php

declare(strict_types=1);

namespace App\Repositories\Blog;

use App\Models\Blog;
use App\Utility;
use Illuminate\Http\Request;

class BlogRepository implements BlogRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = Blog::query()->withCount('contents');
        $query = Utility::applySearch($request, $query, ['title']);
        $query = Utility::applySort($request, $query, ['title', 'created_at'], 'created_at');
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?Blog
    {
        return Blog::with(['contents.images'])->withCount('contents')->find($id);
    }

    public function create(array $data): Blog
    {
        return Blog::create($data);
    }

    public function update(Blog $blog, array $data): Blog
    {
        $blog->update($data);

        return $blog->fresh(['contents.images']);
    }

    public function delete(int|string $id): bool
    {
        $blog = Blog::find($id);
        if (! $blog) {
            return false;
        }

        return (bool) $blog->delete();
    }
}
