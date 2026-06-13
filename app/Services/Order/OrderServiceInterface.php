<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Models\Order;
use Illuminate\Http\Request;

interface OrderServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Order;

    /**
     * @return array<string, mixed>
     */
    public function getReceiptData(int|string $id): array;
}
