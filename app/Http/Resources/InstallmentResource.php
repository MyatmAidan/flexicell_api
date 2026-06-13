<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InstallmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $paidCount = $this->relationLoaded('payments')
            ? $this->payments->where('status', 'paid')->count()
            : null;
        $totalPayments = $this->relationLoaded('payments')
            ? $this->payments->count()
            : null;

        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'installment_rate_id' => $this->installment_rate_id,
            'total_amount' => (float) $this->total_amount,
            'down_payment' => (float) $this->down_payment,
            'monthly_amount' => (float) $this->monthly_amount,
            'remaining_amount' => (float) ($this->remaining_amount ?? 0),
            'months' => $this->months,
            'start_date' => $this->start_date?->toDateString(),
            'payments_paid_count' => $paidCount,
            'payments_total_count' => $totalPayments,
            'order' => $this->whenLoaded('order', fn () => $this->order ? [
                'id' => $this->order->id,
                'grand_total' => (float) $this->order->grand_total,
                'order_status' => $this->order->order_status,
                'shipping_address' => $this->order->shipping_address,
                'customer' => $this->order->relationLoaded('customer') && $this->order->customer ? [
                    'id' => $this->order->customer->id,
                    'name' => $this->order->customer->name,
                    'phone' => $this->order->customer->phone,
                ] : null,
                'items' => $this->order->relationLoaded('items')
                    ? $this->order->items->map(fn ($item) => [
                        'id' => $item->id,
                        'quantity' => (int) $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                        'total' => (float) $item->total,
                        'product' => $item->relationLoaded('product') && $item->product ? [
                            'id' => $item->product->id,
                            'model_name' => $item->product->phoneModel?->model_name,
                            'brand_name' => $item->product->phoneModel?->brand?->brand_name,
                        ] : null,
                        'device' => $item->relationLoaded('device') && $item->device ? [
                            'id' => $item->device->id,
                            'imei' => $item->device->imei,
                        ] : null,
                    ])
                    : null,
                'payment_customer' => $this->order->relationLoaded('paymentCustomer') && $this->order->paymentCustomer ? [
                    'id' => $this->order->paymentCustomer->id,
                    'payment_method' => $this->order->paymentCustomer->payment_method,
                    'amount' => (float) $this->order->paymentCustomer->amount,
                    'nrc' => $this->order->paymentCustomer->nrc,
                    'attachments' => $this->order->paymentCustomer->attachments,
                ] : null,
            ] : null),
            'rate' => $this->whenLoaded('rate', fn () => $this->rate ? [
                'id' => $this->rate->id,
                'rate' => $this->rate->rate ?? null,
                'month_option' => $this->rate->month_option ?? null,
            ] : null),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'amount' => (float) $payment->amount,
                'status' => $payment->status,
                'paid_date' => $payment->paid_date?->toDateString(),
            ])),
            'resolved_payment_customer' => $this->when(
                $this->relationLoaded('resolvedPaymentCustomer') && $this->resolvedPaymentCustomer,
                fn () => [
                    'id' => $this->resolvedPaymentCustomer->id,
                    'payment_method' => $this->resolvedPaymentCustomer->payment_method,
                    'amount' => (float) $this->resolvedPaymentCustomer->amount,
                    'nrc' => $this->resolvedPaymentCustomer->nrc,
                    'attachments' => $this->resolvedPaymentCustomer->attachments,
                ]
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
