<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phone_model_id' => ['required', 'exists:phone_models,id'],
            'product_type' => ['required', 'in:new,second hand'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'array'],
            'image.*' => ['nullable', 'file', 'image', 'max:5120'],
        ];
    }
}
