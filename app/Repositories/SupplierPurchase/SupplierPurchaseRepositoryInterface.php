<?php

declare(strict_types=1);

namespace App\Repositories\SupplierPurchase;

use App\Models\SupplierPurchase;
use Illuminate\Http\Request;

interface SupplierPurchaseRepositoryInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?SupplierPurchase;
}
