<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Api;
use Throwable;

class TelegramService implements TelegramServiceInterface
{
    public function __construct(
        private readonly Container $container
    ) {}

    public function isConfigured(): bool
    {
        if (! config('services.telegram.enabled', true)) {
            return false;
        }

        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        return is_string($token) && $token !== ''
            && ($chatId !== null && $chatId !== '');
    }

    public function notifyNewOrder(Order $order): void
    {
        $order->loadMissing([
            'customer',
            'items.productVariant.product.phoneModel',
            'items.productVariant.ramOption',
            'items.productVariant.storageOption',
            'items.productVariant.colorOption',
            'items.device',
        ]);

        $customerLine = 'Walk-in / no customer';
        if ($order->customer) {
            $c = $order->customer;
            $customerLine = $this->escape($c->name ?? '—');
            if (! empty($c->phone)) {
                $customerLine .= ' · ' . $this->escape($c->phone);
            }
        }

        $itemLines = [];
        foreach ($order->items as $item) {
            $rawLabel = $item->productVariant?->displayLabel() ?? 'Unknown variant';
            if ($item->device && is_string($item->device->imei) && $item->device->imei !== '') {
                $rawLabel .= ' · IMEI ' . $item->device->imei;
            }
            $qty = max(1, (int) $item->quantity);
            $lineTotal = number_format((float) $item->total, 2);
            $itemLines[] = '• ' . $this->escape($rawLabel) . ' ×' . $qty . ' — ' . $this->escape($lineTotal);
        }

        $itemCount = $order->items->count();
        $itemsBlock = $itemLines !== []
            ? "\n<b>Lines</b>\n" . implode("\n", $itemLines)
            : "\n<i>No line items loaded.</i>";

        $total = number_format((float) $order->grand_total, 2);

        $text = "<b>🛒 Flexicell — New order</b>\n"
            . 'Order #' . $this->escape((string) $order->id) . "\n"
            . "Customer: {$customerLine}\n"
            . "Items: {$itemCount}\n"
            . 'Grand total: ' . $this->escape($total) . "\n"
            . 'Status: ' . $this->escape((string) $order->order_status)
            . $itemsBlock;

        $this->sendHtml($text);
    }

    public function notifyOutOfStock(ProductVariant $variant): void
    {
        $label = $this->escape($variant->displayLabel());

        $text = "<b>⚠️ Flexicell — Out of stock</b>\n"
            . "{$label}\n"
            . 'Available quantity is <b>0</b>. Restock or adjust listings.';

        $this->sendHtml($text);
    }

    public function notifyLowStock(ProductVariant $variant): void
    {
        $label = $this->escape($variant->displayLabel());
        $stock = (int) $variant->stock;
        $threshold = (int) $variant->low_stock_threshold;

        $text = "<b>📉 Flexicell — Low stock</b>\n"
            . "{$label}\n"
            . "Remaining: <b>{$stock}</b> (threshold ≤ {$threshold})";

        $this->sendHtml($text);
    }

    public function runDailySalesSummary(): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'message' => 'Telegram is not configured. Add TELEGRAM_BOT_TOKEN and TELEGRAM_CHAT_ID to your .env file.',
            ];
        }

        $start = now()->startOfDay();
        $end = now()->copy()->endOfDay();

        $base = Order::query()
            ->where('status', 'active')
            ->whereBetween('order_date', [$start, $end]);

        $count = (clone $base)->count();
        $revenue = (clone $base)->sum('grand_total');

        $this->sendDailySalesSummary(
            $count,
            number_format((float) $revenue, 2),
            now()->toDateString()
        );

        return [
            'ok' => true,
            'message' => 'Today’s sales summary was sent to your Telegram group.',
        ];
    }

    public function runDailyStockReport(): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'message' => 'Telegram is not configured. Add TELEGRAM_BOT_TOKEN and TELEGRAM_CHAT_ID to your .env file.',
            ];
        }

        $variants = ProductVariant::query()
            ->with(['product.phoneModel', 'ramOption', 'storageOption', 'colorOption'])
            ->orderBy('product_id')
            ->orderBy('id')
            ->get();

        $devicePriceByVariant = DB::table('devices')
            ->whereNull('order_id')
            ->where('status', 'available')
            ->where('selling_price', '>', 0)
            ->groupBy('product_variant_id')
            ->selectRaw('product_variant_id, MIN(selling_price) as min_p, MAX(selling_price) as max_p')
            ->get()
            ->keyBy(fn ($r) => (int) $r->product_variant_id);

        $lines = [];
        foreach ($variants as $v) {
            $label = $v->displayLabel();
            $qty = (int) $v->stock;
            $price = $this->formatVariantPriceMmk($v, $devicePriceByVariant->get($v->id));
            $lines[] = "{$label} | Qty: {$qty} | Price: {$price}";
        }

        if ($lines === []) {
            $lines[] = 'No product variants found.';
        }

        $this->sendDailyStockReport($lines);

        return [
            'ok' => true,
            'message' => 'Stock report was sent to your Telegram group.',
        ];
    }

    /**
     * @param  list<string>  $lines
     */
    private function sendDailyStockReport(array $lines): void
    {
        $escapedLines = array_map(fn (string $line) => $this->escape($line), $lines);

        $header = "<b>📦 Flexicell — Stock report</b>\n"
            . 'Date: ' . $this->escape(now()->toDateTimeString()) . "\n\n";

        $body = implode("\n", $escapedLines);

        $this->sendHtml($header . $body);
    }

    private function sendDailySalesSummary(int $orderCount, string $revenueFormatted, string $dateLabel): void
    {
        $text = "<b>📊 Flexicell — Daily sales</b>\n"
            . "Date: {$this->escape($dateLabel)}\n"
            . "Orders: <b>{$orderCount}</b>\n"
            . "Revenue: <b>{$this->escape($revenueFormatted)}</b>";

        $this->sendHtml($text);
    }

    private function sendHtml(string $html): void
    {
        foreach ($this->chunkMessage($html) as $chunk) {
            $this->sendMessageRaw($chunk);
        }
    }

    /**
     * @return list<string>
     */
    private function chunkMessage(string $text, int $maxLen = 4096): array
    {
        if (mb_strlen($text) <= $maxLen) {
            return [$text];
        }

        $chunks = [];
        $remaining = $text;

        while (mb_strlen($remaining) > $maxLen) {
            $chunk = mb_substr($remaining, 0, $maxLen);
            $nl = mb_strrpos($chunk, "\n");
            if ($nl !== false && $nl > 100) {
                $chunk = mb_substr($chunk, 0, $nl);
            }
            $chunks[] = $chunk;
            $remaining = mb_substr($remaining, mb_strlen($chunk));
            $remaining = ltrim($remaining, "\n");
        }

        if ($remaining !== '') {
            $chunks[] = $remaining;
        }

        return $chunks;
    }

    private function sendMessageRaw(string $text): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        try {
            /** @var Api $api */
            $api = $this->container->make(Api::class);
            $api->sendMessage([
                'chat_id' => config('services.telegram.chat_id'),
                'text' => $text,
                'parse_mode' => 'HTML',
            ]);
        } catch (Throwable $e) {
            Log::warning('Telegram sendMessage failed', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function formatVariantPriceMmk(ProductVariant $v, ?object $devicePriceRow): string
    {
        if ($devicePriceRow !== null) {
            $min = (float) $devicePriceRow->min_p;
            $max = (float) $devicePriceRow->max_p;
            if ($min > 0 && $max > 0) {
                if (abs($min - $max) < 0.005) {
                    return number_format($min, 0) . ' Ks';
                }

                return number_format($min, 0) . ' ~ ' . number_format($max, 0) . ' Ks';
            }
        }

        if ($v->price !== null && $v->price !== '') {
            return number_format((float) $v->price, 0) . ' Ks';
        }

        return '—';
    }
}
