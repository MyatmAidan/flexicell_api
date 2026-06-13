<?php

namespace App\Http\Requests\Brand;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBrandRequest extends FormRequest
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
            'brand_name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('brands', 'brand_name')->ignore($this->route('id')),
            ],
            'logo' => ['nullable', 'image'],
            'color' => ['nullable', 'string', 'max:7'],
        ];
    }
}
