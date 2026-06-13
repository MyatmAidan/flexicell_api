<?php

declare(strict_types=1);

namespace App\Repositories\SupplierPurchase;

use App\Models\SupplierPurchase;
use App\Utility;
use Illuminate\Http\Request;

class SupplierPurchaseRepository implements SupplierPurchaseRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = SupplierPurchase::query()
            ->with('supplier:id,company_name')
            ->withCount('items');

        $query = Utility::applySearch($request, $query, [
            'invoice_number',
            'supplier.company_name',
            'notes',
        ]);
        $query = Utility::applySort($request, $query, ['purchase_at', 'created_at', 'grand_total'], 'created_at');
        $query = Utility::applyFilter($request, $query, ['supplier_id', 'status']);
        $query = Utility::applySearchDateBetween($request, $query, 'purchase_at');
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?SupplierPurchase
    {
        return SupplierPurchase::with([
            'supplier',
            'user',
            'items.productVariant.product.phoneModel.brand',
            'items.productVariant.product.phoneModel.category',
            'items.productVariant.ramOption',
            'items.productVariant.storageOption',
            'items.productVariant.colorOption',
            'devices.productVariant',
        ])->find($id);
    }
}
