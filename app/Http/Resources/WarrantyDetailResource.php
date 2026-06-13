<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WarrantyDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $phoneModel = $this->device?->product?->phoneModel;

        return [
            'id' => $this->id,
            'warranty_id' => $this->warranty_id,
            'device_id' => $this->device_id,
            'customer_id' => $this->customer_id,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'status' => $this->status,
            'computed_status' => $this->computed_status,
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer?->id,
                'name' => $this->customer?->name,
                'phone' => $this->customer?->phone,
            ]),
            'device' => $this->whenLoaded('device', fn () => [
                'id' => $this->device?->id,
                'imei' => $this->device?->imei,
                'device_name' => trim(($phoneModel?->brand?->brand_name ?? '') . ' ' . ($phoneModel?->model_name ?? '')),
                'storage' => $this->device?->productVariant?->storageOption?->name,
            ]),
            'warranty' => $this->whenLoaded('warranty', fn () => [
                'id' => $this->warranty?->id,
                'warranty_month' => $this->warranty?->warranty_month,
                'status' => $this->warranty?->status,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
