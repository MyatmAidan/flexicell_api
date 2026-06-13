<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierPurchaseItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $variant = $this->productVariant;

        return [
            'id' => $this->id,
            'product_variant_id' => $this->product_variant_id,
            'variant_label' => $variant?->displayLabel(),
            'quantity' => (int) $this->quantity,
            'received_quantity' => (int) $this->received_quantity,
            'remaining_quantity' => $this->remainingQuantity(),
            'unit_cost' => (float) $this->unit_cost,
            'total_cost' => (float) $this->total_cost,
            'ram' => $variant?->ramOption?->name,
            'storage' => $variant?->storageOption?->name,
            'color' => $variant?->colorOption?->name,
            'model_name' => $variant?->product?->phoneModel?->model_name,
            'brand_name' => $variant?->product?->phoneModel?->brand?->brand_name,
        ];
    }
}
