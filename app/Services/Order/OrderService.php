<?php

declare(strict_types=1);

namespace App\Services\Order;

use App\Models\Order;
use App\Utility;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class OrderService implements OrderServiceInterface
{
    private const LIST_RELATIONS = ['customer', 'installment', 'items'];

    private const DETAIL_RELATIONS = [
        'customer',
        'items.product.phoneModel.brand',
        'items.device',
        'installment.rate',
        'installment.payments',
        'tradeIn.secondPhonePurchase.phoneModel.brand',
        'tradeIn.secondPhonePurchase.ramOption',
        'tradeIn.secondPhonePurchase.storageOption',
        'tradeIn.secondPhonePurchase.colorOption',
        'paymentCustomer',
    ];

    public function getAll(Request $request)
    {
        $query = Order::with(self::LIST_RELATIONS)->withCount('items');

        $query = Utility::applySearch($request, $query, [
            'id',
            'shipping_address',
            'order_status',
            'customer.name',
        ]);

        $query = Utility::applyFilter($request, $query, ['order_status', 'customer_id']);
        $query = Utility::applySearchDateBetween($request, $query, 'order_date');
        $query = Utility::applySort(
            $request,
            $query,
            ['id', 'grand_total', 'order_status', 'order_date', 'created_at'],
            'id'
        );
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?Order
    {
        return Order::with(self::DETAIL_RELATIONS)->find($id);
    }

    public function getReceiptData(int|string $id): array
    {
        $order = $this->findById($id);

        if (! $order) {
            throw new ModelNotFoundException('Order not found');
        }

        $tradeIn = null;
        if ($order->tradeIn?->secondPhonePurchase) {
            $pur = $order->tradeIn->secondPhonePurchase;
            $tradeIn = [
                'model' => trim(($pur->phoneModel?->brand?->brand_name ?? '') . ' ' . ($pur->phoneModel?->model_name ?? '')),
                'imei' => $pur->imei,
                'condition_grade' => $pur->condition_grade,
                'battery_percentage' => $pur->battery_percentage,
                'specs' => collect([
                    $pur->ramOption?->name,
                    $pur->storageOption?->name,
                    $pur->colorOption?->name,
                ])->filter()->values()->all(),
                'trade_in_credit' => (float) $order->tradeIn->trade_in_credit,
            ];
        }

        $items = $order->items->map(fn ($item) => [
            'product_id' => $item->product?->id ?? $item->product_variant_id,
            'model_name' => $item->product?->phoneModel?->model_name ?? 'Product',
            'imei' => $item->device?->imei,
            'unit_price' => (float) $item->unit_price,
            'quantity' => (int) $item->quantity,
            'total' => (float) $item->total,
        ]);

        $payment = null;
        if ($order->installment) {
            $payment = [
                'type' => 'installment',
                'months' => $order->installment->months,
                'monthly_amount' => (float) ($order->installment->monthly_amount ?? 0),
                'down_payment' => (float) ($order->installment->down_payment ?? 0),
            ];
        } else {
            $payment = [
                'type' => 'cash',
                'status' => 'paid',
                'reference' => strtoupper(uniqid()),
            ];
        }

        return [
            'store' => [
                'name' => 'Flexicell',
                'tagline' => 'The helpful place.',
                'address' => 'Mandalay, Myanmar',
                'phone' => '09-768768464',
            ],
            'order' => [
                'id' => $order->id,
                'formatted_id' => str_pad((string) $order->id, 7, '0', STR_PAD_LEFT),
                'barcode' => str_pad((string) $order->id, 12, '0', STR_PAD_LEFT),
                'order_date' => $order->order_date?->toIso8601String(),
                'order_date_display' => $order->order_date
                    ? $order->order_date->format('m/d/Y, h:i:s A')
                    : now()->format('m/d/Y, h:i:s A'),
                'customer_name' => $order->customer?->name ?? 'Walk-in',
                'customer_phone' => $order->customer?->phone,
            ],
            'trade_in' => $tradeIn,
            'items' => $items,
            'totals' => [
                'subtotal' => (float) ($order->total_amount ?? 0),
                'discount' => (float) ($order->discount_amount ?? 0),
                'trade_in_credit' => $tradeIn ? (float) $order->tradeIn->trade_in_credit : 0,
                'tax' => 0.0,
                'grand_total' => (float) ($order->grand_total ?? 0),
            ],
            'payment' => $payment,
        ];
    }
}
