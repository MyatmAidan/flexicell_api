<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'points' => (int) $this->points,
            'account_type' => $this->user_id ? 'registered' : 'walk-in',
            'orders_count' => $this->when(isset($this->orders_count), (int) $this->orders_count),
            'orders' => $this->whenLoaded('orders', fn () => $this->orders->map(fn ($order) => [
                'id' => $order->id,
                'order_date' => $order->order_date?->toIso8601String(),
                'order_status' => $order->order_status,
                'total_amount' => (float) ($order->total_amount ?? 0),
                'grand_total' => (float) ($order->grand_total ?? 0),
                'user' => $order->relationLoaded('user') && $order->user ? [
                    'id' => $order->user->id,
                    'name' => $order->user->name,
                ] : null,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
