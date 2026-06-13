<?php

declare(strict_types=1);

namespace App\Services\TradeInSale;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

interface TradeInSaleServiceInterface
{
    /**
     * @return array<string, mixed>
     */
    public function bootstrap(): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function searchCustomers(?string $query): array;

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function checkout(array $validated, int|string $userId, Request $request): array;
}
