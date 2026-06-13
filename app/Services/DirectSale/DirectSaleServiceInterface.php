<?php

declare(strict_types=1);

namespace App\Services\DirectSale;

use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

interface DirectSaleServiceInterface
{
    /**
     * @return array<string, mixed>
     */
    public function bootstrap(): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function searchProducts(?string $query): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function searchCustomers(?string $query): array;

    /**
     * @return array<string, mixed>
     */
    public function searchDevices(?string $imei): array;

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function checkVariantStock(array $params): array;

    /**
     * @return array<string, mixed>
     */
    public function variants(Product $product): array;

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<UploadedFile>|null  $attachments
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function checkout(array $payload, int|string $userId, ?array $attachments = null): array;
}
