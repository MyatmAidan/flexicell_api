<?php

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeviceRequest extends FormRequest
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
            'product_id' => ['required', 'exists:products,id'],
            'imei' => [
                'required',
                'string',
                Rule::unique('devices', 'imei')->ignore($this->route('id')),
            ],
            'ram_option_id' => ['required', 'exists:ram_options,id'],
            'storage_option_id' => ['required', 'exists:storage_options,id'],
            'color_option_id' => ['required_without:new_color_name', 'nullable', 'exists:color_options,id'],
            'new_color_name' => ['nullable', 'string', 'max:255'],
            'new_color_value' => ['nullable', 'string', 'max:7'],
            'battery_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'condition_grade' => ['required', 'string', 'max:20'],
            'warranty_id' => ['nullable', 'exists:warranties,id'],
            'status' => ['nullable', 'in:available,sold,reserved,defective'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'image' => ['nullable', 'array'],
            'image.*' => ['nullable'],
        ];
    }
}
