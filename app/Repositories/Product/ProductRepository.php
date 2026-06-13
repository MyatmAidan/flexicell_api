<?php

declare(strict_types=1);

namespace App\Repositories\Product;

use App\Models\Product;
use App\Utility;
use Illuminate\Http\Request;

class ProductRepository implements ProductRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = Product::query()
            ->with(['phoneModel.brand', 'phoneModel.category'])
            ->withCount([
                'devices as available_devices_count' => function ($q) {
                    $q->where('status', 'available')
                        ->whereNull('order_id')
                        ->where('imei', 'not like', 'PENDING-%');
                },
            ]);

        $query = Utility::applySearch($request, $query, [
            'phoneModel.model_name',
            'phoneModel.brand.brand_name',
            'product_type',
        ]);
        $query = Utility::applySort($request, $query, ['product_type', 'created_at'], 'created_at');
        $query = Utility::applyFilter($request, $query, ['phone_model_id', 'product_type']);
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?Product
    {
        return Product::with(['phoneModel.brand', 'phoneModel.category'])
            ->withCount([
                'devices as available_devices_count' => function ($q) {
                    $q->where('status', 'available')
                        ->whereNull('order_id')
                        ->where('imei', 'not like', 'PENDING-%');
                },
            ])
            ->find($id);
    }

    public function create(array $data): Product
    {
        return Product::create($data);
    }

    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        return $product->fresh(['phoneModel.brand', 'phoneModel.category']);
    }

    public function delete(int|string $id): bool
    {
        $product = Product::find($id);
        if (! $product) {
            return false;
        }

        return (bool) $product->delete();
    }

    public function findByPhoneModelAndType(int $phoneModelId, string $productType): ?Product
    {
        return Product::where('phone_model_id', $phoneModelId)
            ->where('product_type', $productType)
            ->first();
    }
}
