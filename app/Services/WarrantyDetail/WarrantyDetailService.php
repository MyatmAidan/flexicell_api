<?php

declare(strict_types=1);

namespace App\Services\WarrantyDetail;

use App\Models\WarrantyDetail;
use App\Utility;
use Illuminate\Http\Request;

class WarrantyDetailService implements WarrantyDetailServiceInterface
{
    public function getAll(Request $request)
    {
        $query = WarrantyDetail::query()->with([
            'customer',
            'device.product.phoneModel.brand',
            'device.productVariant.storageOption',
            'warranty',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('start_date', 'like', "%{$search}%")
                    ->orWhere('end_date', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('device', fn ($dq) => $dq->where('imei', 'like', "%{$search}%"))
                    ->orWhereHas('device.product.phoneModel', function ($pq) use ($search) {
                        $pq->where('model_name', 'like', "%{$search}%")
                            ->orWhereHas('brand', fn ($bq) => $bq->where('brand_name', 'like', "%{$search}%"));
                    })
                    ->orWhereHas('device.productVariant.storageOption', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $query = Utility::applyFilter($request, $query, ['customer_id', 'device_id', 'warranty_id', 'status']);
        $query = Utility::applySearchDateBetween($request, $query, 'start_date');
        $query = Utility::applySort(
            $request,
            $query,
            ['id', 'start_date', 'end_date', 'status', 'created_at'],
            'id'
        );
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }
}
