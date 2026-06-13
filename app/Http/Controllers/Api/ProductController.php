<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImportExcelRequest;
use App\Http\Requests\Product\CreateProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Services\Product\ProductServiceInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProductController extends Controller
{
    public function __construct(
        private ProductServiceInterface $productService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'products.view');
        $paginator = $this->productService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            ProductResource::class,
            'Products retrieved successfully.'
        );
    }

    public function store(CreateProductRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'products.create');
        $product = $this->productService->create($request);
        $message = $request->input('product_type') === 'second hand'
            ? 'Second-hand device purchased and added to inventory.'
            : 'Product catalog entry created successfully.';

        return ApiResponse::created(
            ProductResource::make($product),
            $message
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'products.view');
        $product = $this->productService->findById($id);

        if (! $product) {
            return ApiResponse::notFound('Product not found');
        }

        return ApiResponse::success(
            ProductResource::make($product),
            'Product retrieved successfully'
        );
    }

    public function update(UpdateProductRequest $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'products.update');

        try {
            $product = $this->productService->update($id, $request);
        } catch (ModelNotFoundException) {
            return ApiResponse::notFound('Product not found');
        }

        return ApiResponse::updated(
            ProductResource::make($product),
            'Product updated successfully'
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'products.delete');

        if (! $this->productService->delete($id)) {
            return ApiResponse::notFound('Product not found');
        }

        return ApiResponse::deleted('Product deleted successfully');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $this->requirePermission($request, 'products.view');

        return $this->productService->export();
    }

    public function template(Request $request): BinaryFileResponse
    {
        $this->requirePermission($request, 'products.view');

        return $this->productService->template();
    }

    public function import(ImportExcelRequest $request): JsonResponse
    {
        $this->requirePermission($request, 'products.create');
        $result = $this->productService->import($request->file('file'));
        $payload = $result->toArray();
        $code = ($result->created + $result->updated) > 0 ? 200 : (count($result->errors) > 0 ? 422 : 200);

        return ApiResponse::success($payload, $payload['message'], $code);
    }
}
