<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ContactRequest;
use App\Http\Requests\Storefront\WarrantyCheckRequest;
use App\Models\Blog;
use App\Models\Product;
use App\Services\Storefront\StorefrontServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    public function __construct(
        private StorefrontServiceInterface $storefrontService
    ) {}

    public function scrollProducts(Request $request): JsonResponse
    {
        $result = $this->storefrontService->scrollProducts($request);

        return ApiResponse::successWithMeta(
            $result['items'],
            [
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
                'has_more' => $result['has_more'],
                'total' => $result['total'],
            ],
            'Products retrieved successfully.'
        );
    }

    public function scrollBlogs(Request $request): JsonResponse
    {
        $result = $this->storefrontService->scrollBlogs($request);

        return ApiResponse::successWithMeta(
            $result['items'],
            [
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
                'has_more' => $result['has_more'],
                'total' => $result['total'],
            ],
            'Blogs retrieved successfully.'
        );
    }

    public function searchProducts(Request $request): JsonResponse
    {
        $result = $this->storefrontService->searchProducts($request);

        return ApiResponse::successWithMeta(
            [
                'products' => $result['products'],
                'categories' => $result['categories'],
                'brands' => $result['brands'],
            ],
            [
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
                'has_more' => $result['has_more'],
                'total' => $result['total'],
            ],
            'Product search completed.'
        );
    }

    public function productDetail(Product $product): JsonResponse
    {
        return ApiResponse::success(
            $this->storefrontService->productDetail($product),
            'Product detail retrieved.'
        );
    }

    public function categories(): JsonResponse
    {
        return ApiResponse::success(
            $this->storefrontService->listCategories(),
            'Categories retrieved successfully.'
        );
    }

    public function brands(Request $request): JsonResponse
    {
        $categoryId = $request->filled('category_id')
            ? (int) $request->input('category_id')
            : null;

        return ApiResponse::success(
            $this->storefrontService->listBrands($categoryId),
            'Brands retrieved successfully.'
        );
    }

    public function blogs(Request $request): JsonResponse
    {
        $result = $this->storefrontService->listBlogs($request);

        return ApiResponse::successWithMeta(
            $result['items'],
            [
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
                'per_page' => $result['per_page'],
                'total' => $result['total'],
            ],
            'Blogs retrieved successfully.'
        );
    }

    public function blogDetail(Blog $blog): JsonResponse
    {
        return ApiResponse::success(
            $this->storefrontService->blogDetail($blog),
            'Blog detail retrieved.'
        );
    }

    public function warrantyCheck(WarrantyCheckRequest $request): JsonResponse
    {
        $result = $this->storefrontService->warrantyCheck($request->validated('imei'));

        if (! $result['found']) {
            return ApiResponse::notFound('No device was found for this IMEI.');
        }

        return ApiResponse::success($result, 'Warranty check completed.');
    }

    public function contact(ContactRequest $request): JsonResponse
    {
        $this->storefrontService->contact($request->validated(), $request->ip());

        return ApiResponse::success(
            ['submitted' => true],
            'Thank you for your message. We will get back to you as soon as we can.'
        );
    }
}
