<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierPurchaseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $totalQty = $this->relationLoaded('items')
            ? (int) $this->items->sum('quantity')
            : null;
        $receivedQty = $this->relationLoaded('items')
            ? (int) $this->items->sum('received_quantity')
            : null;

        return [
            'id' => $this->id,
            'supplier_id' => $this->supplier_id,
            'supplier_name' => $this->whenLoaded('supplier', fn () => $this->supplier?->company_name),
            'user_id' => $this->user_id,
            'user_name' => $this->whenLoaded('user', fn () => $this->user?->name),
            'invoice_number' => $this->invoice_number,
            'total_amount' => (float) $this->total_amount,
            'tax_amount' => (float) $this->tax_amount,
            'discount_amount' => (float) $this->discount_amount,
            'grand_total' => (float) $this->grand_total,
            'paid_amount' => (float) $this->paid_amount,
            'credit_amount' => (float) $this->credit_amount,
            'status' => (int) $this->status,
            'status_label' => $this->statusLabel(),
            'purchase_at' => $this->purchase_at?->toIso8601String(),
            'received_at' => $this->received_at?->toIso8601String(),
            'notes' => $this->notes,
            'items_count' => $this->when(isset($this->items_count), (int) $this->items_count),
            'receive_progress' => $totalQty !== null ? [
                'received' => $receivedQty,
                'total' => $totalQty,
            ] : null,
            'items' => SupplierPurchaseItemResource::collection($this->whenLoaded('items')),
            'devices' => DeviceResource::collection($this->whenLoaded('devices')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
