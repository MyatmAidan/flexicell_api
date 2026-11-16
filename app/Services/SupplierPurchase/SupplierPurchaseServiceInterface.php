<?php

declare(strict_types=1);

namespace App\Services\SupplierPurchase;

use App\Models\SupplierPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

interface SupplierPurchaseServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?SupplierPurchase;

    public function create(array $data, string $userId): SupplierPurchase;

    /**
     * @param  array<int, list<array<string, mixed>>>  $devicesByItemId
     */
    public function receive(SupplierPurchase $purchase, array $devicesByItemId): SupplierPurchase;

    public function delete(SupplierPurchase $purchase): void;

    public function searchVariants(Request $request): Collection;
}
