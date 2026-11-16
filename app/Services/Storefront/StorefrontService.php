<?php

declare(strict_types=1);

namespace App\Services\Storefront;

use App\Models\Blog;
use App\Models\Brands;
use App\Models\Category;
use App\Models\Device;
use App\Models\Phone_model;
use App\Models\Product;
use App\Models\WarrantyDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StorefrontService implements StorefrontServiceInterface
{
    /**
     * @return list<string>
     */
    private function productImagePaths(mixed $image): array
    {
        if (is_array($image)) {
            return array_values(array_filter($image, fn ($path) => is_string($path) && $path !== ''));
        }

        if (is_string($image) && $image !== '') {
            $decoded = json_decode($image, true);

            return is_array($decoded)
                ? array_values(array_filter($decoded, fn ($path) => is_string($path) && $path !== ''))
                : [$image];
        }

        return [];
    }

    /**
     * Extra spec rows stored on the phone model description JSON.
     *
     * @return list<array{key: string, value: string}>
     */
    private function phoneModelDescriptionSpecs(?Phone_model $phoneModel): array
    {
        $description = $phoneModel?->description;
        if (! is_array($description)) {
            return [];
        }

        $specs = [];
        foreach ($description as $index => $item) {
            if (is_array($item)) {
                $key = trim((string) ($item['key'] ?? ''));
                $value = trim((string) ($item['value'] ?? ''));
                if ($value === '') {
                    continue;
                }
                $specs[] = [
                    'key' => $key !== '' ? $key : (string) ((int) $index + 1),
                    'value' => $value,
                ];
            } elseif (is_string($index) && (is_string($item) || is_numeric($item)) && trim((string) $item) !== '') {
                $specs[] = ['key' => $index, 'value' => (string) $item];
            } elseif (is_string($item) && trim($item) !== '') {
                $specs[] = ['key' => (string) ((int) $index + 1), 'value' => $item];
            }
        }

        return $specs;
    }

    /**
     * @return list<array{name: string, value: string|null}>
     */
    private function phoneModelColors(mixed $colors): array
    {
        if (! is_array($colors)) {
            return [];
        }

        $out = [];
        foreach ($colors as $color) {
            if (is_string($color) && trim($color) !== '') {
                $out[] = ['name' => trim($color), 'value' => null];
                continue;
            }
            if (! is_array($color)) {
                continue;
            }
            $name = trim((string) ($color['name'] ?? ''));
            $hex = $color['value'] ?? $color['hex'] ?? null;
            $hex = is_string($hex) && $hex !== '' ? $hex : null;
            if ($name === '' && $hex) {
                $name = $hex;
            }
            if ($name !== '') {
                $out[] = ['name' => $name, 'value' => $hex];
            }
        }

        return $out;
    }

    /**
     * @return list<array{name: string, value: string|null}>
     */
    private function productColors(Product $product, ?Phone_model $phoneModel): array
    {
        $colors = $this->phoneModelColors($phoneModel?->available_color);
        if ($colors !== []) {
            return $colors;
        }

        $product->loadMissing('variants.colorOption');

        return $product->variants
            ->map(fn ($variant) => $variant->colorOption)
            ->filter()
            ->unique('id')
            ->map(function ($color) {
                $name = trim((string) ($color->name ?? ''));
                $value = is_string($color->value ?? null) ? $color->value : null;
                if ($name === '' && $value) {
                    $name = $value;
                }

                return $name !== '' ? ['name' => $name, 'value' => $value] : null;
            })
            ->filter()
            ->values()
            ->all();
    }

    public function scrollProducts(Request $request): array
    {
        $type = $request->input('type', 'new');
        $page = max(1, (int) $request->input('page', 1));
        $perPage = 4;

        $query = Product::with('phoneModel.brand', 'phoneModel.category')
            ->withCount(['devices as available_devices_count' => function ($q) {
                $q->where('status', 'available');
            }]);

        if ($type === 'popular') {
            $query->orderByDesc('available_devices_count');
        } elseif ($type === 'bestseller') {
            $query->withCount('devices')->orderByDesc('devices_count');
        } else {
            $query->orderByDesc('created_at');
        }

        $products = $query->paginate($perPage, ['*'], 'page', $page);

        $data = $products->getCollection()->map(function ($product) {
            $images = $this->productImagePaths($product->image);
            $firstImage = $images[0] ?? null;
            $brand = $product->phoneModel?->brand;
            $isSoldOut = (int) $product->available_devices_count <= 0;

            return [
                'id' => $product->id,
                'model_name' => $product->phoneModel?->model_name ?? '-',
                'category_name' => $product->phoneModel?->category?->category_name ?? 'Gadget',
                'brand_name' => $brand?->brand_name ?? '',
                'brand_logo' => $brand && $brand->logo ? $brand->logoUrl() : null,
                'image' => $firstImage ? asset('storage/products/'.$firstImage) : null,
                'selling_price' => (float) $product->selling_price,
                'is_sold_out' => $isSoldOut,
                'url' => '/api/products/'.$product->id,
            ];
        });

        return [
            'items' => $data->values()->all(),
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
            'has_more' => $products->hasMorePages(),
            'total' => $products->total(),
        ];
    }

    public function scrollBlogs(Request $request): array
    {
        $page = max(1, (int) $request->input('page', 1));
        $perPage = max(1, min(24, (int) $request->input('per_page', 3)));

        $blogs = Blog::withCount('contents')->latest()->paginate($perPage, ['*'], 'page', $page);

        $data = $blogs->getCollection()->map(function ($blog) {
            return [
                'id' => $blog->id,
                'title' => $blog->title,
                'thumbnail' => $blog->thumbnail ? asset('storage/blogs/'.$blog->thumbnail) : null,
                'date' => $blog->created_at->format('M d, Y'),
                'sections_count' => $blog->contents_count,
                'sections_label' => $blog->contents_count === 1 ? 'section' : 'sections',
                'url' => '/api/blogs/'.$blog->id,
            ];
        });

        return [
            'items' => $data->values()->all(),
            'current_page' => $blogs->currentPage(),
            'last_page' => $blogs->lastPage(),
            'has_more' => $blogs->hasMorePages(),
            'total' => $blogs->total(),
        ];
    }

    public function searchProducts(Request $request): array
    {
        $query = Product::with('phoneModel.brand', 'phoneModel.category')
            ->withCount([
                'devices as available_device_count' => function ($q) {
                    $q->where('status', 'available')->whereNull('order_id');
                },
            ]);

        if ($request->filled('category_id')) {
            $categoryId = $request->input('category_id');
            $query->whereHas('phoneModel', function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            });
        }

        if ($request->filled('brand_id')) {
            $brandId = $request->input('brand_id');
            $query->whereHas('phoneModel', function ($q) use ($brandId) {
                $q->where('brand_id', $brandId);
            });
        }

        if ($request->filled('query')) {
            $term = $request->input('query');
            $query->whereHas('phoneModel', function ($q) use ($term) {
                $q->where('model_name', 'like', '%'.$term.'%')
                    ->orWhereHas('brand', function ($qb) use ($term) {
                        $qb->where('brand_name', 'like', '%'.$term.'%');
                    });
            });
        }

        $page = max(1, (int) $request->input('page', 1));
        $perPage = max(1, min(24, (int) $request->input('per_page', 12)));

        $products = $query->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);

        $items = $products->getCollection()->map(function ($product) {
            $images = $this->productImagePaths($product->image);
            $firstImage = $images[0] ?? null;
            $brand = $product->phoneModel?->brand;

            return [
                'id' => $product->id,
                'model_name' => $product->phoneModel?->model_name ?? '-',
                'category_name' => $product->phoneModel?->category?->category_name ?? 'Gadget',
                'brand_name' => $brand?->brand_name ?? '',
                'brand_logo' => $brand && $brand->logo ? $brand->logoUrl() : null,
                'image' => $firstImage ? asset('storage/products/'.$firstImage) : null,
                'selling_price' => (float) $product->selling_price,
                'available_device_count' => (int) $product->available_device_count,
                'is_sold_out' => (int) $product->available_device_count <= 0,
                'url' => '/api/products/'.$product->id,
            ];
        })->values()->all();

        return [
            'products' => $items,
            'categories' => Category::all(['id', 'category_name'])->all(),
            'brands' => Brands::all(['id', 'brand_name', 'logo'])->map(fn ($b) => [
                'id' => $b->id,
                'brand_name' => $b->brand_name,
                'logo' => $b->logoUrl(),
            ])->all(),
            'current_page' => $products->currentPage(),
            'last_page' => $products->lastPage(),
            'has_more' => $products->hasMorePages(),
            'total' => $products->total(),
        ];
    }

    public function productDetail(Product $product): array
    {
        $product->load('phoneModel.brand', 'phoneModel.category');
        $phoneModel = $product->phoneModel;
        $productImages = $this->productImagePaths($product->image);
        $modelImages = $this->productImagePaths($phoneModel?->image);

        $images = collect($productImages)
            ->map(fn ($img) => asset('storage/products/'.$img))
            ->concat(collect($modelImages)->map(fn ($img) => asset('storage/phone_model/'.$img)))
            ->unique()
            ->values()
            ->all();

        return [
            'id' => $product->id,
            'model_name' => $phoneModel?->model_name ?? '-',
            'brand_name' => $phoneModel?->brand?->brand_name ?? '',
            'category_name' => $phoneModel?->category?->category_name ?? 'Gadget',
            'product_type' => $product->product_type,
            'description' => $product->description,
            'processor' => $phoneModel?->processor,
            'battery_capacity' => $phoneModel?->battery_capacity,
            'release_year' => $phoneModel?->release_year,
            'selling_price' => (float) $product->selling_price,
            'stock_quantity' => (int) $product->stock_quantity,
            'images' => $images,
            'available_colors' => $this->productColors($product, $phoneModel),
            'specifications' => $this->phoneModelDescriptionSpecs($phoneModel),
        ];
    }

    public function listCategories(): array
    {
        return Category::query()
            ->orderBy('category_name')
            ->get(['id', 'category_name'])
            ->all();
    }

    public function listBrands(?int $categoryId = null): array
    {
        $query = Brands::query()->orderBy('brand_name');

        $query->whereHas('phone_model', function ($q) use ($categoryId) {
            $q->whereHas('products');
            if ($categoryId !== null) {
                $q->where('category_id', $categoryId);
            }
        });

        return $query->get(['id', 'brand_name', 'logo'])->map(fn ($brand) => [
            'id' => $brand->id,
            'brand_name' => $brand->brand_name,
            'logo' => $brand->logoUrl(),
        ])->all();
    }

    public function listBlogs(Request $request): array
    {
        $perPage = max(1, min(50, (int) $request->input('per_page', 9)));
        $blogs = Blog::withCount('contents')->latest()->paginate($perPage);

        $items = $blogs->getCollection()->map(function ($blog) {
            return [
                'id' => $blog->id,
                'title' => $blog->title,
                'thumbnail' => $blog->thumbnail ? asset('storage/blogs/'.$blog->thumbnail) : null,
                'date' => $blog->created_at->format('M d, Y'),
                'sections_count' => $blog->contents_count,
                'url' => '/api/blogs/'.$blog->id,
            ];
        })->values()->all();

        return [
            'items' => $items,
            'current_page' => $blogs->currentPage(),
            'last_page' => $blogs->lastPage(),
            'per_page' => $blogs->perPage(),
            'total' => $blogs->total(),
        ];
    }

    public function blogDetail(Blog $blog): array
    {
        $contents = $blog->contents()->with('images')->get();

        return [
            'id' => $blog->id,
            'title' => $blog->title,
            'thumbnail' => $blog->thumbnail ? asset('storage/blogs/'.$blog->thumbnail) : null,
            'date' => $blog->created_at->format('M d, Y'),
            'contents' => $contents->map(function ($content) {
                return [
                    'id' => $content->id,
                    'heading' => $content->heading,
                    'content' => $content->content,
                    'order' => $content->order,
                    'images' => $content->images->map(fn ($img) => [
                        'id' => $img->id,
                        'url' => asset('storage/'.$img->image_path),
                    ])->values()->all(),
                ];
            })->values()->all(),
        ];
    }

    public function warrantyCheck(string $imei): array
    {
        $raw = trim($imei);
        $normalized = preg_replace('/[\s\-]/', '', $raw);

        $device = Device::query()
            ->with([
                'product.phoneModel.brand',
                'product.phoneModel.category',
                'productVariant.ramOption',
                'productVariant.storageOption',
                'productVariant.colorOption',
                'warranty',
            ])
            ->where('imei', 'not like', 'PENDING-%')
            ->where(function ($q) use ($raw, $normalized) {
                $q->where('imei', $raw)
                    ->orWhere('imei', $normalized)
                    ->orWhereRaw(
                        "REPLACE(REPLACE(imei, ' ', ''), '-', '') = ?",
                        [$normalized]
                    );
            })
            ->first();

        if (! $device) {
            return [
                'found' => false,
                'device' => null,
                'warranty' => null,
            ];
        }

        $warrantyDetail = WarrantyDetail::query()
            ->with(['warranty', 'customer'])
            ->where('device_id', $device->id)
            ->latest('id')
            ->first();

        $product = $device->product;
        $variant = $device->productVariant;

        return [
            'found' => true,
            'device' => [
                'imei' => $device->imei,
                'model_name' => $product?->phoneModel?->model_name,
                'brand_name' => $product?->phoneModel?->brand?->brand_name,
                'category_name' => $product?->phoneModel?->category?->category_name,
                'ram' => $variant?->ramOption?->value,
                'storage' => $variant?->storageOption?->value,
                'color' => $variant?->colorOption?->value,
                'condition_grade' => $device->condition_grade,
                'battery_percentage' => $device->battery_percentage,
            ],
            'warranty' => $warrantyDetail ? [
                'status' => $warrantyDetail->status,
                'start_date' => $warrantyDetail->start_date,
                'end_date' => $warrantyDetail->end_date,
                'warranty_month' => $warrantyDetail->warranty?->warranty_month,
                'customer_name' => $warrantyDetail->customer?->name,
            ] : null,
        ];
    }

    public function contact(array $data, ?string $ip): array
    {
        Log::info('Contact form submission', [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'],
            'ip' => $ip,
        ]);

        return ['submitted' => true];
    }
}
