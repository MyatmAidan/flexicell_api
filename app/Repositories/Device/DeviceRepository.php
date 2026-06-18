<?php

declare(strict_types=1);

namespace App\Repositories\Device;

use App\Models\Device;
use App\Utility;
use Illuminate\Http\Request;

class DeviceRepository implements DeviceRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = Device::query()->with([
            'productVariant.product.phoneModel.brand',
            'productVariant.ramOption',
            'productVariant.storageOption',
            'productVariant.colorOption',
            'supplierPurchase',
            'warranty',
        ]);

        $query = Utility::applySearch($request, $query, [
            'imei',
            'status',
            'condition_grade',
            'productVariant.product.phoneModel.model_name',
            'productVariant.product.phoneModel.brand.brand_name',
            'productVariant.ramOption.value',
            'productVariant.storageOption.value',
            'productVariant.colorOption.name',
            'productVariant.colorOption.value',
        ]);
        $query = Utility::applySort($request, $query, ['imei', 'status', 'created_at'], 'created_at');
        $query = Utility::applyFilter($request, $query, ['status', 'warranty_id']);

        if ($request->filled('product_id')) {
            $productId = (int) $request->input('product_id');
            $query->whereHas('productVariant', function ($variantQuery) use ($productId) {
                $variantQuery->where('product_id', $productId);
            });
        }

        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?Device
    {
        return Device::with([
            'productVariant.product.phoneModel.brand',
            'productVariant.ramOption',
            'productVariant.storageOption',
            'productVariant.colorOption',
            'supplierPurchase',
            'warranty',
        ])->find($id);
    }

    public function create(array $data): Device
    {
        return Device::create($data);
    }

    public function update(Device $device, array $data): Device
    {
        $device->update($data);

        return $device->fresh([
            'productVariant.product.phoneModel.brand',
            'productVariant.ramOption',
            'productVariant.storageOption',
            'productVariant.colorOption',
            'supplierPurchase',
            'warranty',
        ]);
    }

    public function delete(int|string $id): bool
    {
        $device = Device::find($id);
        if (! $device) {
            return false;
        }

        return (bool) $device->delete();
    }
}
