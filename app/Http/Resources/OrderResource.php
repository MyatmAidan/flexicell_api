<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'user_id' => $this->user_id,
            'shipping_address' => $this->shipping_address,
            'total_amount' => (float) ($this->total_amount ?? 0),
            'discount_amount' => (float) ($this->discount_amount ?? 0),
            'grand_total' => (float) ($this->grand_total ?? 0),
            'order_status' => $this->order_status,
            'order_date' => $this->order_date?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'items_count' => $this->when(isset($this->items_count), $this->items_count),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer?->id,
                'name' => $this->customer?->name,
                'phone' => $this->customer?->phone,
                'email' => $this->customer?->email,
                'address' => $this->customer?->address,
            ]),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_variant_id' => $item->product_variant_id,
                'device_id' => $item->device_id,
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
                    'status' => $item->device->status,
                ] : null,
            ])),
            'installment' => $this->whenLoaded('installment', fn () => $this->installment ? [
                'id' => $this->installment->id,
                'total_amount' => (float) $this->installment->total_amount,
                'down_payment' => (float) $this->installment->down_payment,
                'monthly_amount' => (float) $this->installment->monthly_amount,
                'remaining_amount' => (float) ($this->installment->remaining_amount ?? 0),
                'months' => $this->installment->months,
                'start_date' => $this->installment->start_date?->toDateString(),
                'rate' => $this->installment->relationLoaded('rate') && $this->installment->rate ? [
                    'id' => $this->installment->rate->id,
                    'rate' => $this->installment->rate->rate ?? null,
                    'month_option' => $this->installment->rate->month_option ?? null,
                ] : null,
                'payments' => $this->installment->relationLoaded('payments')
                    ? $this->installment->payments->map(fn ($payment) => [
                        'id' => $payment->id,
                        'amount' => (float) $payment->amount,
                        'status' => $payment->status,
                        'paid_date' => $payment->paid_date?->toDateString(),
                    ])
                    : null,
            ] : null),
            'trade_in' => $this->whenLoaded('tradeIn', fn () => $this->tradeIn ? [
                'id' => $this->tradeIn->id,
                'trade_in_credit' => (float) $this->tradeIn->trade_in_credit,
                'second_phone_purchase' => $this->tradeIn->relationLoaded('secondPhonePurchase') && $this->tradeIn->secondPhonePurchase ? [
                    'id' => $this->tradeIn->secondPhonePurchase->id,
                    'imei' => $this->tradeIn->secondPhonePurchase->imei,
                    'condition_grade' => $this->tradeIn->secondPhonePurchase->condition_grade,
                    'battery_percentage' => $this->tradeIn->secondPhonePurchase->battery_percentage,
                    'model_name' => $this->tradeIn->secondPhonePurchase->phoneModel?->model_name,
                    'brand_name' => $this->tradeIn->secondPhonePurchase->phoneModel?->brand?->brand_name,
                    'ram' => $this->tradeIn->secondPhonePurchase->ramOption?->name,
                    'storage' => $this->tradeIn->secondPhonePurchase->storageOption?->name,
                    'color' => $this->tradeIn->secondPhonePurchase->colorOption?->name,
                ] : null,
            ] : null),
            'payment_customer' => $this->whenLoaded('paymentCustomer', fn () => $this->paymentCustomer ? [
                'id' => $this->paymentCustomer->id,
                'payment_method' => $this->paymentCustomer->payment_method,
                'amount' => (float) $this->paymentCustomer->amount,
                'nrc' => $this->paymentCustomer->nrc,
                'attachments' => $this->paymentCustomer->attachments,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
