<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_name' => $this->company_name,
            'phone' => $this->phone,
            'address' => $this->address,
            'debt_total' => (float) $this->debt_total,
            'purchases_count' => $this->when(isset($this->purchases_count), $this->purchases_count),
            'purchases' => $this->whenLoaded('purchases', fn () => $this->purchases->map(fn ($purchase) => [
                'id' => $purchase->id,
                'purchase_at' => $purchase->purchase_at?->toIso8601String(),
                'grand_total' => $purchase->grand_total,
                'paid_amount' => $purchase->paid_amount,
                'credit_amount' => $purchase->credit_amount,
                'status' => $purchase->status,
                'status_label' => method_exists($purchase, 'statusLabel') ? $purchase->statusLabel() : null,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
