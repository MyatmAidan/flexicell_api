<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $variant = $this->productVariant;
        $product = $variant?->product;

        return [
            'id' => $this->id,
            'product_id' => $variant?->product_id,
            'product_variant_id' => $this->product_variant_id,
            'product_name' => $product && $product->phoneModel
                ? $product->phoneModel->model_name . ' (' . $product->product_type . ')'
                : null,
            'brand_name' => $product?->phoneModel?->brand?->brand_name,
            'imei' => $this->imei,
            'ram_option_id' => $variant?->ram_option_id,
            'ram' => $variant?->ramOption?->value,
            'storage_option_id' => $variant?->storage_option_id,
            'storage' => $variant?->storageOption?->value,
            'color_option_id' => $variant?->color_option_id,
            'color' => $variant?->colorOption?->value,
            'color_name' => $variant?->colorOption?->name,
            'warranty_id' => $this->warranty_id,
            'warranty_months' => $this->warranty?->warranty_month,
            'battery_percentage' => $this->battery_percentage,
            'condition_grade' => $this->condition_grade,
            'status' => $this->status,
            'purchase_price' => $this->purchase_price !== null ? (float) $this->purchase_price : null,
            'selling_price' => $this->selling_price !== null ? (float) $this->selling_price : null,
            'stock_source' => $this->stockSourceLabel(),
            'supplier_purchase_id' => $this->supplier_purchase_id,
            'second_purchase_id' => $this->second_purchase_id,
            'image' => $this->image,
            'image_urls' => $this->imageUrls(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return list<string>
     */
    private function imageUrls(): array
    {
        $images = is_array($this->image) ? $this->image : [];

        return array_map(
            fn (string $file) => asset('storage/devices/' . $file),
            $images
        );
    }
}
