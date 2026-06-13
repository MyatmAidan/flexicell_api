<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'phone_model_id' => $this->phone_model_id,
            'model_name' => $this->whenLoaded('phoneModel', fn () => $this->phoneModel?->model_name),
            'brand_name' => $this->when(
                $this->relationLoaded('phoneModel'),
                fn () => $this->phoneModel?->brand?->brand_name
            ),
            'product_type' => $this->product_type,
            'description' => $this->description,
            'image' => $this->image,
            'image_urls' => $this->imageUrls(),
            'available_devices_count' => $this->when(
                isset($this->available_devices_count),
                (int) $this->available_devices_count
            ),
            'selling_price' => (float) $this->selling_price,
            'stock_quantity' => (int) $this->stock_quantity,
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
            fn (string $file) => asset('storage/products/' . $file),
            $images
        );
    }
}
