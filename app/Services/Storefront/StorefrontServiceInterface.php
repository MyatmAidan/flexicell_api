<?php

declare(strict_types=1);

namespace App\Services\Storefront;

use App\Models\Blog;
use App\Models\Product;
use Illuminate\Http\Request;

interface StorefrontServiceInterface
{
    /**
     * @return array<string, mixed>
     */
    public function scrollProducts(Request $request): array;

    /**
     * @return array<string, mixed>
     */
    public function scrollBlogs(Request $request): array;

    /**
     * @return array<string, mixed>
     */
    public function searchProducts(Request $request): array;

    /**
     * @return array<string, mixed>
     */
    public function productDetail(Product $product): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function listCategories(): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function listBrands(?int $categoryId = null): array;

    /**
     * @return array<string, mixed>
     */
    public function listBlogs(Request $request): array;

    /**
     * @return array<string, mixed>
     */
    public function blogDetail(Blog $blog): array;

    /**
     * @return array<string, mixed>
     */
    public function warrantyCheck(string $imei): array;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function contact(array $data, ?string $ip): array;
}
