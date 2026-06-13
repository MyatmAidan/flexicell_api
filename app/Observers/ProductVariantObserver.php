<?php

namespace App\Observers;

use App\Models\ProductVariant;
use App\Services\Telegram\TelegramServiceInterface;

class ProductVariantObserver
{
    public function __construct(
        private readonly TelegramServiceInterface $telegram
    ) {}

    public function updated(ProductVariant $variant): void
    {
        if (! $variant->wasChanged('stock')) {
            return;
        }

        $old = $variant->getOriginal('stock');
        $new = (int) $variant->stock;
        $oldInt = is_numeric($old) ? (int) $old : 0;
        $threshold = (int) $variant->low_stock_threshold;

        if ($new === 0 && $oldInt > 0) {
            $this->telegram->notifyOutOfStock($variant);

            return;
        }

        if ($new > 0 && $new <= $threshold && $oldInt > $threshold) {
            $this->telegram->notifyLowStock($variant);
        }
    }
}
