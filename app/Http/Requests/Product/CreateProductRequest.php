<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class CreateProductRequest extends FormRequest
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
        $rules = [
            'phone_model_id' => ['required', 'exists:phone_models,id'],
            'product_type' => ['required', 'in:new,second hand'],
            'warranty_id' => ['nullable', 'exists:warranties,id'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'array'],
            'image.*' => ['nullable', 'file', 'image', 'max:5120'],
        ];

        if ($this->input('product_type') === 'second hand') {
            $rules = array_merge($rules, [
                'imei' => ['required', 'unique:devices,imei'],
                'ram_option_id' => ['required', 'exists:ram_options,id'],
                'storage_option_id' => ['required', 'exists:storage_options,id'],
                'color_option_id' => ['required_without:new_color_name', 'nullable', 'exists:color_options,id'],
                'new_color_name' => ['nullable', 'string', 'max:255'],
                'new_color_value' => ['nullable', 'string', 'max:7'],
                'battery_percentage' => ['required', 'integer', 'min:0', 'max:100'],
                'condition_grade' => ['required', 'string'],
                'buy_price' => ['required', 'numeric', 'min:0'],
                'purchase_at' => ['nullable', 'date'],
            ]);
        }

        return $rules;
    }
}
