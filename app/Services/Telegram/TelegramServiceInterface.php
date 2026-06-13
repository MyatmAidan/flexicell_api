<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Models\Order;
use App\Models\ProductVariant;

interface TelegramServiceInterface
{
    public function isConfigured(): bool;

    public function notifyNewOrder(Order $order): void;

    public function notifyOutOfStock(ProductVariant $variant): void;

    public function notifyLowStock(ProductVariant $variant): void;

    /**
     * @return array{ok: bool, message: string}
     */
    public function runDailySalesSummary(): array;

    /**
     * @return array{ok: bool, message: string}
     */
    public function runDailyStockReport(): array;
}
