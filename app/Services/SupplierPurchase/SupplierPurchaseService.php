<?php

declare(strict_types=1);

namespace App\Services\SupplierPurchase;

use App\Models\Device;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\SupplierPurchase;
use App\Models\SupplierPurchaseItem;
use App\Repositories\SupplierPurchase\SupplierPurchaseRepositoryInterface;
use App\Support\VariantStock;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierPurchaseService implements SupplierPurchaseServiceInterface
{
    public function __construct(
        private SupplierPurchaseRepositoryInterface $supplierPurchaseRepository
    ) {}

    public function getAll(Request $request)
    {
        return $this->supplierPurchaseRepository->getAll($request);
    }

    public function findById(int|string $id): ?SupplierPurchase
    {
        return $this->supplierPurchaseRepository->findById($id);
    }

    public function create(array $data, string $userId): SupplierPurchase
    {
        return DB::transaction(function () use ($data, $userId) {
            $itemRows = $this->buildItemRows($data['items'] ?? []);
            $totals = $this->computeTotals($itemRows, $data);

            $purchase = SupplierPurchase::create([
                'supplier_id' => $data['supplier_id'],
                'user_id' => $userId,
                'invoice_number' => $this->allocateInvoiceNumber(),
                'total_amount' => $totals['total_amount'],
                'tax_amount' => $totals['tax_amount'],
                'discount_amount' => $totals['discount_amount'],
                'grand_total' => $totals['grand_total'],
                'paid_amount' => $totals['paid_amount'],
                'credit_amount' => $totals['credit_amount'],
                'status' => $totals['status'],
                'purchase_at' => $data['purchase_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($itemRows as $row) {
                $purchase->items()->create($row);
            }

            $this->syncSupplierDebt($purchase->supplier_id);

            return $purchase->load(['items.productVariant.product.phoneModel', 'supplier', 'user']);
        });
    }

    public function receive(SupplierPurchase $purchase, array $devicesByItemId): SupplierPurchase
    {
        if ($purchase->isFullyReceived()) {
            throw ValidationException::withMessages([
                'purchase' => ['This purchase is already fully received.'],
            ]);
        }

        return DB::transaction(function () use ($purchase, $devicesByItemId) {
            $purchase->load('items.productVariant');

            foreach ($purchase->items as $item) {
                $incoming = $devicesByItemId[$item->id] ?? [];
                if ($incoming === []) {
                    continue;
                }

                $remaining = $item->remainingQuantity();
                if (count($incoming) > $remaining) {
                    throw ValidationException::withMessages([
                        "items.{$item->id}" => ["Cannot receive more than {$remaining} unit(s) for this line."],
                    ]);
                }

                foreach ($incoming as $row) {
                    $imei = trim((string) ($row['imei'] ?? ''));
                    if ($imei === '') {
                        continue;
                    }

                    if (Device::query()->where('imei', $imei)->exists()) {
                        throw ValidationException::withMessages([
                            'imei' => ["IMEI {$imei} is already in inventory."],
                        ]);
                    }

                    Device::create([
                        'product_variant_id' => $item->product_variant_id,
                        'supplier_purchase_id' => $purchase->id,
                        'supplier_purchase_item_id' => $item->id,
                        'imei' => $imei,
                        'warranty_id' => $row['warranty_id'] ?? null,
                        'battery_percentage' => (int) ($row['battery_percentage'] ?? 100),
                        'condition_grade' => $row['condition_grade'] ?? 'NEW',
                        'status' => 'available',
                        'purchase_price' => $item->unit_cost,
                        'selling_price' => $row['selling_price'] ?? $item->productVariant?->price,
                    ]);

                    $item->increment('received_quantity');
                }

                VariantStock::syncSingleVariantStock((int) $item->product_variant_id);
            }

            $purchase->refresh()->load('items');

            if ($purchase->isFullyReceived()) {
                $purchase->update([
                    'received_at' => now(),
                    'status' => (float) $purchase->credit_amount <= 0
                        ? SupplierPurchase::STATUS_COMPLETED
                        : ((float) $purchase->paid_amount > 0
                            ? SupplierPurchase::STATUS_PARTIAL_PAID
                            : SupplierPurchase::STATUS_UNPAID),
                ]);
            }

            $this->syncSupplierDebt($purchase->supplier_id);

            return $purchase->fresh([
                'items.productVariant.product.phoneModel',
                'devices.productVariant',
                'supplier',
                'user',
            ]);
        });
    }

    public function delete(SupplierPurchase $purchase): void
    {
        if ($purchase->devices()->exists()) {
            throw ValidationException::withMessages([
                'purchase' => ['Cannot delete a purchase that already has received devices.'],
            ]);
        }

        DB::transaction(function () use ($purchase) {
            $supplierId = $purchase->supplier_id;
            $purchase->items()->delete();
            $purchase->delete();
            $this->syncSupplierDebt($supplierId);
        });
    }

    public function searchVariants(Request $request): Collection
    {
        $q = trim((string) $request->get('q', ''));
        $limit = (int) $request->get('limit', $q === '' ? 500 : 50);
        $limit = max(1, min(500, $limit));

        return ProductVariant::query()
            ->with(['product.phoneModel.brand', 'ramOption', 'storageOption', 'colorOption'])
            ->whereHas('product', fn ($query) => $query->where('product_type', 'new'))
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('product.phoneModel', fn ($pm) => $pm->where('model_name', 'like', "%{$q}%"));
            })
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function allocateInvoiceNumber(): string
    {
        $prefix = 'PO-' . now()->format('Ymd') . '-';
        $last = SupplierPurchase::query()
            ->where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('invoice_number');

        $seq = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<int, array{product_variant_id:int,quantity:int,unit_cost:float}>  $items
     * @return array<int, array<string, mixed>>
     */
    private function buildItemRows(array $items): array
    {
        $rows = [];
        foreach ($items as $item) {
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $unit = round((float) ($item['unit_cost'] ?? 0), 2);
            $rows[] = [
                'product_variant_id' => (int) $item['product_variant_id'],
                'quantity' => $qty,
                'received_quantity' => 0,
                'unit_cost' => $unit,
                'total_cost' => round($unit * $qty, 2),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $itemRows
     * @param  array<string, mixed>  $data
     * @return array{total_amount:float,tax_amount:float,discount_amount:float,grand_total:float,paid_amount:float,credit_amount:float,status:int}
     */
    private function computeTotals(array $itemRows, array $data): array
    {
        $totalAmount = round(array_sum(array_column($itemRows, 'total_cost')), 2);
        $tax = round((float) ($data['tax_amount'] ?? 0), 2);
        $discount = round((float) ($data['discount_amount'] ?? 0), 2);
        $grand = round($totalAmount + $tax - $discount, 2);
        $paid = round(min($grand, max(0, (float) ($data['paid_amount'] ?? 0))), 2);
        $credit = round(max(0, $grand - $paid), 2);

        $status = (int) ($data['status'] ?? 0);
        if ($status === 0) {
            if ($paid > 0 && $credit > 0) {
                $status = SupplierPurchase::STATUS_PARTIAL_PAID;
            } else {
                $status = SupplierPurchase::STATUS_UNPAID;
            }
        }

        return [
            'total_amount' => $totalAmount,
            'tax_amount' => $tax,
            'discount_amount' => $discount,
            'grand_total' => $grand,
            'paid_amount' => $paid,
            'credit_amount' => $credit,
            'status' => $status,
        ];
    }

    private function syncSupplierDebt(int $supplierId): void
    {
        $debt = SupplierPurchase::query()
            ->where('supplier_id', $supplierId)
            ->sum('credit_amount');

        Supplier::query()->whereKey($supplierId)->update([
            'debt_total' => $debt,
        ]);
    }
}
