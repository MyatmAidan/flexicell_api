<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Blog\CreateBlogRequest;
use App\Http\Requests\Blog\UpdateBlogRequest;
use App\Http\Resources\BlogResource;
use App\Services\Blog\BlogServiceInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function __construct(
        private BlogServiceInterface $blogService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'blogs.view');
        $paginator = $this->blogService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            BlogResource::class,
            'Blogs retrieved successfully.'
        );
    }

    public function store(CreateBlogRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'blogs.create');
        $blog = $this->blogService->create($request);

        return ApiResponse::created(
            BlogResource::make($blog),
            'Blog created successfully'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'blogs.view');
        $blog = $this->blogService->findById($id);

        if (! $blog) {
            return ApiResponse::notFound('Blog not found');
        }

        return ApiResponse::success(
            BlogResource::make($blog),
            'Blog retrieved successfully'
        );
    }

    public function update(UpdateBlogRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'blogs.update');

        try {
            $blog = $this->blogService->update($id, $request);
        } catch (ModelNotFoundException) {
            return ApiResponse::notFound('Blog not found');
        }

        return ApiResponse::updated(
            BlogResource::make($blog),
            'Blog updated successfully'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'blogs.delete');

        if (! $this->blogService->delete($id)) {
            return ApiResponse::notFound('Blog not found');
        }

        return ApiResponse::deleted('Blog deleted successfully');
    }
}
