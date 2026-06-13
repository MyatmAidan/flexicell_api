<?php

namespace App\Http\Requests\PhoneModel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePhoneModelRequest extends FormRequest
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
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('phone_models', 'model_name')->ignore($this->route('id')),
            ],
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
            'image.*' => ['nullable'],
        ];
    }
}
