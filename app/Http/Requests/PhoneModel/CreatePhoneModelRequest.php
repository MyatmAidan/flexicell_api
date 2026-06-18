<?php

namespace App\Http\Requests\PhoneModel;

use Illuminate\Foundation\Http\FormRequest;

class CreatePhoneModelRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255', 'unique:phone_models,model_name'],
            'brand_id' => ['required', 'exists:brands,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'processor' => ['required', 'string'],
            'battery_capacity' => ['required', 'integer'],
            'release_year' => ['nullable', 'digits:4'],
            'description' => ['nullable', 'array'],
            'description.*.key' => ['nullable', 'string'],
            'description.*.value' => ['nullable', 'string'],
            'available_color' => ['nullable', 'array'],
            'available_color.*.name' => ['nullable', 'string'],
            'available_color.*.value' => ['nullable', 'string'],
            'image' => ['nullable', 'array'],
            'image.*' => ['nullable', 'file', 'image', 'max:10240'],
        ];
    }
}
