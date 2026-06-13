<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Category\BulkDeleteCategoryRequest;
use App\Http\Requests\Category\CreateCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Services\Category\CategoryServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        private CategoryServiceInterface $categoryService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'categories.view');
        $paginator = $this->categoryService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            CategoryResource::class,
            'All categories retrieved.'
        );
    }

    public function store(CreateCategoryRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'categories.create');
        $category = $this->categoryService->create($request);

        return ApiResponse::created(
            CategoryResource::make($category),
            'Category created successfully'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'categories.view');
        $category = $this->categoryService->findById($id);

        if (! $category) {
            return ApiResponse::notFound('Category not found');
        }

        return ApiResponse::success(
            CategoryResource::make($category),
            'Category retrieved successfully'
        );
    }

    public function update(UpdateCategoryRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'categories.update');
        $category = $this->categoryService->update($id, $request);

        return ApiResponse::updated(
            CategoryResource::make($category),
            'Category updated successfully'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'categories.delete');

        $category = $this->categoryService->findById($id);
        if (! $category) {
            return ApiResponse::notFound('Category not found');
        }

        $deleted = $this->categoryService->delete($id, $request);

        if (! $deleted) {
            return ApiResponse::notFound('Category not found');
        }

        return ApiResponse::deleted('Category deleted successfully');
    }

    public function bulkDestroy(BulkDeleteCategoryRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'categories.delete');

        $ids = $request->validated('ids');
        $deleted = $this->categoryService->bulkDelete($ids, $request);

        return ApiResponse::success(
            null,
            $deleted === 1 ? 'Category deleted successfully' : "{$deleted} categories deleted successfully"
        );
    }
}
