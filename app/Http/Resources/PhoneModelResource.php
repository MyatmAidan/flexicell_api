<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PhoneModelResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'model_name' => $this->model_name,
            'brand_id' => $this->brand_id,
            'brand_name' => $this->whenLoaded('brand', fn () => $this->brand?->brand_name),
            'category_id' => $this->category_id,
            'category_name' => $this->whenLoaded('category', fn () => $this->category?->category_name),
            'processor' => $this->processor,
            'battery_capacity' => $this->battery_capacity,
            'release_year' => $this->release_year,
            'description' => $this->description,
            'available_color' => $this->available_color,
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
            fn (string $file) => asset('storage/phone_model/' . $file),
            $images
        );
    }
}
